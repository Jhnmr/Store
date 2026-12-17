<?php

namespace App\Console\Commands;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Reference;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoCatalogSeeder;
use Database\Seeders\DemoServicesSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Carga una tienda de prueba completa para revisarla en tu computadora: productos y servicios de
 * ejemplo, métodos de pago con datos ficticios, un cupón, pedidos de los últimos 30 días y un
 * usuario por rol. Las contraseñas se generan al azar la primera vez y se conservan en las siguientes
 * ejecuciones (salvo con --nuevas-contrasenas); solo se muestran aquí y en un archivo privado local.
 * Los correos del administrador y del cliente se pueden cambiar en el .env (DEMO_ADMIN_EMAIL,
 * DEMO_CUSTOMER_EMAIL), así un correo personal nunca queda escrito en el repositorio. Se niega a funcionar fuera del entorno local para que nunca llegue a un servidor real, salvo en una demo
 * pública marcada con STORE_DEMO_PUBLIC=true, cuya base se borra en cada arranque.
 */
class LoadDemo extends Command
{
    protected $signature = 'store:demo
        {--sin-pedidos : No crear pedidos de ejemplo}
        {--nuevas-contrasenas : Generar contraseñas nuevas aunque los usuarios ya existan}';

    protected $description = 'Carga datos y usuarios de prueba (solo en entorno local)';

    /** Usuarios de prueba por defecto: dominio .test, que no existe en internet. */
    public const USERS = [
        Permissions::ROLE_ADMIN => ['Admin de prueba', 'admin@tienda.test'],
        Permissions::ROLE_EMPLOYEE => ['Empleado de prueba', 'empleado@tienda.test'],
        Permissions::ROLE_EDITOR => ['Editor de prueba', 'editor@tienda.test'],
        Permissions::ROLE_CUSTOMER => ['Cliente de prueba', 'cliente@tienda.test'],
    ];

    /** Archivo local (fuera de git) donde quedan los usuarios y contraseñas de prueba. */
    public const CREDENTIALS_FILE = 'app/private/usuarios-de-prueba.txt';

    /**
     * Usuarios de prueba con los correos del .env aplicados al administrador y al cliente.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function users(): array
    {
        $users = self::USERS;
        foreach ([Permissions::ROLE_ADMIN => 'admin_email', Permissions::ROLE_CUSTOMER => 'customer_email'] as $role => $key) {
            $email = strtolower(trim((string) config("store.demo.{$key}")));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $users[$role][1] = $email;
            }
        }

        return $users;
    }

    public function handle(Settings $settings): int
    {
        $public = (bool) config('store.demo.public');
        if (! $public && ! app()->environment('local', 'testing')) {
            $this->error('store:demo solo funciona con APP_ENV=local. No uses datos ni usuarios de prueba en un servidor real.');

            return self::FAILURE;
        }

        $this->components->task('Datos base (países, idiomas, roles, páginas)', fn () => $this->callSilently('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]) === 0);
        $this->components->task('Productos, envíos y servicios de ejemplo', fn () => $this->callSilently('db:seed', ['--class' => DemoCatalogSeeder::class, '--force' => true]) === 0
            && $this->callSilently('db:seed', ['--class' => DemoServicesSeeder::class, '--force' => true]) === 0);

        $this->components->task('Métodos de pago y cupón de prueba', function () use ($settings) {
            foreach (['bank_transfer' => 'Banco de ejemplo · Cuenta 000-000000-0 · Titular: Tienda de prueba', 'sinpe_movil' => 'SINPE Móvil 8888-0000 (número de prueba)'] as $key => $text) {
                if (! $settings->get("payments.{$key}.instructions")) {
                    $settings->setMany([
                        "payments.{$key}.enabled" => true,
                        "payments.{$key}.instructions" => ['es' => "DATOS DE PRUEBA\n{$text}", 'en' => "TEST DATA\n{$text}"],
                    ]);
                }
            }
            Coupon::query()->firstOrCreate(['code' => 'PRUEBA10'], ['type' => 'percent', 'value' => 10, 'active' => true, 'note' => 'Cupón de prueba']);

            return true;
        });

        if ($public) {
            $this->components->task('Nombre y colores de la tienda de muestra', function () use ($settings) {
                $settings->setMany([
                    'name' => 'Nativa',
                    'tagline' => 'Ropa, calzado y accesorios · tienda de demostración',
                    'theme.primary_color' => '#2a6f97',
                ]);

                return true;
            });
        }

        $file = storage_path(self::CREDENTIALS_FILE);
        $saved = $this->option('nuevas-contrasenas') ? [] : $this->savedPasswords($file);
        $users = self::users();

        $credentials = [];
        foreach ($users as $role => [$name, $email]) {
            $user = User::query()->firstOrNew(['email' => $email]);
            $password = $saved[$email] ?? null;
            if (! $user->exists || $password === null || ! Hash::check($password, (string) $user->password)) {
                $password = Str::password(14, symbols: false);
                $user->forceFill(['password' => Hash::make($password)]);
            }
            $user->forceFill(['name' => $user->name ?: $name, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
            $user->syncRoles([$role]);
            $credentials[] = [ucfirst($role), $email, $password];
        }

        if (! $this->option('sin-pedidos') && ! Order::query()->exists()) {
            $customerEmail = $users[Permissions::ROLE_CUSTOMER][1];
            $this->components->task('Pedidos de ejemplo de los últimos 30 días', fn () => $this->orders(User::query()->where('email', $customerEmail)->first()));
        }

        $this->newLine();
        $this->components->warn('Usuarios SOLO para probar en tu computadora (la contraseña se conserva; usa --nuevas-contrasenas para cambiarla):');
        $this->table(['Rol', 'Correo', 'Contraseña'], $credentials);

        File::put($file, 'Usuarios de prueba (solo local) · '.now()->format('Y-m-d H:i')."\n\n"
            .collect($credentials)->map(fn ($row) => implode('  ', $row))->implode("\n")."\n");
        chmod($file, 0600);
        $this->line('También quedaron guardadas en storage/app/private/usuarios-de-prueba.txt');
        if ($public) {
            $this->components->warn('Demo pública: las contraseñas cambian en cada arranque y solo se ven en este registro.');
        }

        return self::SUCCESS;
    }

    /**
     * Contraseñas guardadas en la ejecución anterior, por correo.
     *
     * @return array<string, string>
     */
    private function savedPasswords(string $file): array
    {
        if (! File::exists($file)) {
            return [];
        }

        $passwords = [];
        foreach (preg_split('/\R/', File::get($file)) as $line) {
            $parts = preg_split('/\s{2,}/', trim($line));
            if (count($parts) === 3 && filter_var($parts[1], FILTER_VALIDATE_EMAIL)) {
                $passwords[strtolower($parts[1])] = $parts[2];
            }
        }

        return $passwords;
    }

    /** Pedidos variados para ver el panel, los reportes y las reseñas con datos. */
    private function orders(?User $customer): bool
    {
        $products = Product::query()->where('type', '!=', Product::TYPE_SERVICE)->with('variants')->get()->filter(fn ($product) => $product->variants->isNotEmpty())->values();
        if ($products->isEmpty()) {
            return false;
        }

        $statuses = ['delivered', 'delivered', 'shipped', 'preparing', 'paid', 'pending', 'cancelled'];
        $names = ['Ana López', 'Carlos Ruiz', 'María Gómez', 'José Martínez', 'Lucía Herrera', 'Pedro Castillo'];

        for ($i = 0; $i < 28; $i++) {
            $product = $products[$i % $products->count()];
            $variant = $product->variants->first();
            $quantity = ($i % 3) + 1;
            $line = round((float) $variant->effectivePrice() * $quantity, 2);
            $status = $i === 0 ? 'delivered' : $statuses[$i % count($statuses)];
            $mine = $i % 5 === 0 && $customer !== null;
            $cr = $i % 4 === 0;

            $order = Order::query()->create([
                'reference' => Reference::unique('PED', Order::class),
                'user_id' => $mine ? $customer->id : null,
                'status' => $status,
                'payment_status' => in_array($status, ['pending', 'cancelled'], true) ? 'unpaid' : 'paid',
                'paid_at' => in_array($status, ['pending', 'cancelled'], true) ? null : now(),
                'payment_method' => $i % 2 ? 'bank_transfer' : 'cash_on_delivery',
                'payment_label' => $i % 2 ? 'Transferencia o depósito bancario' : 'Pago contra entrega o al retirar',
                'name' => $mine ? $customer->name : $names[$i % count($names)],
                'email' => $mine ? $customer->email : 'cliente'.($i % count($names)).'@ejemplo.test',
                'phone' => '8888 00'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'locale' => 'es',
                'country_code' => $cr ? 'CR' : 'NI',
                'currency_code' => $cr ? 'CRC' : 'NIO',
                'exchange_rate' => $cr ? 500 : 36.6243,
                'shipping_method' => 'pickup',
                'shipping_label' => 'Retiro en tienda',
                'subtotal' => $line,
                'discount_amount' => 0,
                'shipping_cost' => 0,
                'tax_rate' => 0,
                'tax_amount' => 0,
                'tax_included' => true,
                'total' => $line,
                'weight_grams' => ($product->weight_grams ?? 0) * $quantity,
            ]);
            $order->forceFill(['created_at' => now()->subDays(29 - $i)->setTime(9 + $i % 9, ($i * 7) % 60)])->save();
            $order->items()->create([
                'product_id' => $product->id, 'product_variant_id' => $variant->id,
                'name' => $product->translate('name', 'es'), 'variant_label' => $variant->label('es') ?: null, 'sku' => $variant->sku,
                'unit_price' => $variant->effectivePrice(), 'quantity' => $quantity, 'line_total' => $line,
                'weight_grams' => ($product->weight_grams ?? 0) * $quantity,
            ]);
            $order->statusChanges()->create(['to_status' => $status]);
        }

        return true;
    }
}
