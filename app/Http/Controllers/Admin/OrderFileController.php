<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\OrderFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
class OrderFileController extends Controller
{
    public function download(OrderFile $file): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($file->path),404);
        return Storage::disk('local')->download($file->path, basename($file->original_name));
    }
}
