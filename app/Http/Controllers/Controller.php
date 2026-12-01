<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Validator;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Validasi input. Mengembalikan JsonResponse 422 (format lama yang dibaca frontend:
     * error.details) bila gagal, atau null bila lolos.
     */
    protected function validateJson(array $data, array $rules, array $messages = []): ?JsonResponse
    {
        $validator = Validator::make($data, $rules, $messages);

        return $validator->fails() ? $this->validationFailed($validator) : null;
    }

    protected function validationFailed(ValidatorContract $validator): JsonResponse
    {
        $details = $validator->errors()->all();

        return response()->json([
            'success' => false,
            'messages' => implode(' ', $details), // dibaca beberapa view lama via err.response.data.messages
            'error' => [
                'message' => 'Validasi gagal!',
                'details' => $details,
            ],
        ], 422);
    }

    protected function ok(string $message, $data = null, int $status = 200): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => $data], $status);
    }

    protected function serverError(\Throwable $e): JsonResponse
    {
        report($e);

        return response()->json([
            'success' => false,
            'message' => 'Terjadi kesalahan saat menyimpan data.',
            'messages' => config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan saat menyimpan data.',
        ], 400);
    }

    /**
     * Hapus model berdasarkan id dan kembalikan respons JSON standar.
     */
    protected function deleteById(string $modelClass, $id): JsonResponse
    {
        $deleted = $modelClass::whereKey($id)->delete();

        return response()->json([
            'success' => (bool) $deleted,
            'message' => $deleted ? 'Data berhasil dihapus' : 'Data tidak ditemukan',
        ], $deleted ? 200 : 404);
    }
}
