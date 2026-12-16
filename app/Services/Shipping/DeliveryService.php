<?php

namespace App\Services\Shipping;

use App\Models\DeliveryAttempt;
use App\Models\Order;
use App\Models\User;
use App\Services\Catalog\ImageUploader;
use App\Services\Shop\OrderStatusService;
use App\Support\Settings;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Lo que hace el transportista en la puerta del cliente: entregar con prueba
 * (foto, firma y quién recibió) o registrar un intento fallido con su motivo.
 * Las fotos y firmas se guardan en el disco privado: solo el personal las ve.
 */
class DeliveryService
{
    public const DISK = 'local';

    public const FOLDER = 'delivery-proofs';

    public function __construct(
        private readonly OrderStatusService $statuses,
        private readonly ImageUploader $images,
        private readonly Settings $settings,
    ) {}

    /** always · cod · never: ¿hace falta esta prueba en este pedido? */
    public function requires(string $proof, Order $order): bool
    {
        $rule = (string) $this->settings->get("delivery.{$proof}_required", 'never');

        return $rule === 'always' || ($rule === 'cod' && $order->payment_method === 'cash_on_delivery');
    }

    public function maxAttempts(): int
    {
        return max(1, (int) $this->settings->get('delivery.max_attempts', 3));
    }

    /**
     * @param  array{recipient_name: string, note?: ?string, collected?: bool, latitude?: ?float, longitude?: ?float}  $data
     */
    public function deliver(Order $order, User $courier, array $data, ?UploadedFile $photo, ?string $signature): DeliveryAttempt
    {
        $this->ensureCan($order, 'delivered');

        $errors = [];
        if ($photo === null && $this->requires('photo', $order)) {
            $errors['photo'] = __('Toma una foto del paquete entregado.');
        }
        $signatureImage = $this->decodeSignature($signature);
        if ($signatureImage === null && $this->requires('signature', $order)) {
            $errors['signature'] = __('Pide al cliente que firme en la pantalla.');
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $photoPath = $photo ? $this->images->store($photo, self::FOLDER, 1600, self::DISK) : null;
        $signaturePath = null;
        if ($signatureImage !== null) {
            $signaturePath = self::FOLDER.'/'.Str::random(32).'.png';
            Storage::disk(self::DISK)->put($signaturePath, $signatureImage);
        }

        $note = trim(__('Recibió: :name', ['name' => $data['recipient_name']]).'. '.($data['note'] ?? ''), ' .');

        return DB::transaction(function () use ($order, $courier, $data, $photoPath, $signaturePath, $note) {
            $this->statuses->change($order, 'delivered', $note, $courier);
            $collected = ($data['collected'] ?? false) && $order->payment_status !== 'paid';
            if ($collected) {
                $order->update(['payment_status' => 'paid', 'paid_at' => now()]);
            }
            $order->update(['delivery_attempts' => $order->delivery_attempts + 1, 'delivery_date' => null]);

            return $order->deliveryAttempts()->create([
                'courier_id' => $courier->id,
                'outcome' => 'delivered',
                'note' => $data['note'] ?? null,
                'recipient_name' => $data['recipient_name'],
                'photo_path' => $photoPath,
                'signature_path' => $signaturePath,
                'collected' => $collected,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
            ]);
        });
    }

    /**
     * Intento fallido. Si ya se llegó al máximo de intentos, el paquete regresa a la tienda.
     *
     * @param  array{reason: string, note?: ?string, latitude?: ?float, longitude?: ?float}  $data
     */
    public function fail(Order $order, User $courier, array $data, ?UploadedFile $photo, ?CarbonInterface $retryOn): DeliveryAttempt
    {
        $this->ensureCan($order, 'failed');
        $photoPath = $photo ? $this->images->store($photo, self::FOLDER, 1600, self::DISK) : null;

        return DB::transaction(function () use ($order, $courier, $data, $photoPath, $retryOn) {
            $reason = __(DeliveryAttempt::REASONS[$data['reason']] ?? $data['reason']);
            $note = trim($reason.'. '.($data['note'] ?? ''), ' .');
            $attempts = $order->delivery_attempts + 1;
            $returns = $attempts >= $this->maxAttempts();

            $this->statuses->change($order, 'failed', $note, $courier);
            $order->update([
                'delivery_attempts' => $attempts,
                'delivery_date' => $returns ? null : $retryOn?->toDateString(),
            ]);
            if ($returns) {
                $this->statuses->change($order, 'returned', __('Se alcanzó el máximo de :count intentos; el paquete regresa a la tienda.', ['count' => $this->maxAttempts()]), $courier);
            }

            return $order->deliveryAttempts()->create([
                'courier_id' => $courier->id,
                'outcome' => 'failed',
                'reason' => $data['reason'],
                'note' => $data['note'] ?? null,
                'photo_path' => $photoPath,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
            ]);
        });
    }

    private function ensureCan(Order $order, string $status): void
    {
        if (! in_array($status, $order->allowedTransitions(), true)) {
            throw ValidationException::withMessages(['status' => __('Este pedido ya no se puede marcar así.')]);
        }
    }

    /**
     * La firma llega como imagen PNG en base64 desde el recuadro de firma.
     * Se vuelve a dibujar en una imagen nueva para quedarnos solo con los trazos.
     */
    private function decodeSignature(?string $dataUrl): ?string
    {
        if ($dataUrl === null || ! str_starts_with($dataUrl, 'data:image/png;base64,')) {
            return null;
        }
        $binary = base64_decode(substr($dataUrl, 22), true);
        if ($binary === false || strlen($binary) > 512 * 1024 || @getimagesizefromstring($binary) === false) {
            return null;
        }

        try {
            $image = (new ImageManager(new Driver))->decodeBinary($binary);
            $image->scaleDown(900, 400);

            return (string) $image->encodeUsingFileExtension('png');
        } catch (Throwable) {
            return null;
        }
    }
}
