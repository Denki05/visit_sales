<?php

namespace App\Console\Commands;

use App\Models\VlVisit;
use App\Models\VlVisitPhoto;
use App\Support\VisitPhotoStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Diagnosa read-only: membandingkan baris foto di database dengan file
 * fisik di folder upload, tanpa mencetak kredensial.
 */
class VisitPhotoCheck extends Command
{
    protected $signature = 'visit:photo-check
        {--limit=10 : Jumlah foto terbaru yang ditampilkan}
        {--root= : Override folder fisik upload (absolut)}';

    protected $description = 'Cek konsistensi data foto Visit Light dengan file di server';

    public function handle()
    {
        $limit = max(1, (int) $this->option('limit'));

        if ($this->option('root')) {
            config(['visit_light.upload_root' => $this->option('root')]);
        }

        $root = VisitPhotoStorage::root();

        $this->line('APP_URL        : ' . config('app.url'));
        $this->line('public_path()  : ' . public_path());
        $this->line('VISIT_LIGHT_URL: ' . config('services.visit_light.public_url'));
        $this->line('Root upload    : ' . $root . ' (dari ' . (config('visit_light.upload_root') ? 'VISIT_LIGHT_UPLOAD_ROOT/--root' : 'deteksi otomatis') . ')');

        if (!config('visit_light.upload_root') && app()->runningInConsole()) {
            $this->line('Catatan        : di CLI root web tidak diketahui; bila aplikasi web menyimpan di document root lain, jalankan dengan --root=/path/document_root.');
        }

        $uploads = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, VisitPhotoStorage::RELATIVE_DIR);
        $this->line('Folder upload  : ' . $uploads);
        $this->line('Folder ada     : ' . (is_dir($uploads) ? 'ya' : 'TIDAK'));
        $this->line('Bisa ditulis   : ' . (is_writable($uploads) ? 'ya' : 'TIDAK'));

        if (!Schema::hasTable('vl_visits') || !Schema::hasTable('vl_visit_photos')) {
            $this->error('Tabel vl_visits / vl_visit_photos tidak ditemukan.');

            return 1;
        }

        $this->line('Total visit    : ' . VlVisit::count());
        $this->line('Total baris foto: ' . VlVisitPhoto::count());

        $rows = VlVisitPhoto::orderByDesc('id')->limit($limit)->get();
        if ($rows->isEmpty()) {
            $this->warn('Belum ada baris foto sama sekali. Berarti upload tidak pernah tersimpan di database.');

            return 0;
        }

        $missing = 0;
        $this->line('');
        $this->line('Foto terbaru:');
        foreach ($rows as $row) {
            $absolute = VisitPhotoStorage::absolute($row->file);
            $exists = is_file($absolute);
            if (!$exists) {
                $missing++;
            }

            $this->line(sprintf(
                '#%d visit=%d %s %s %s',
                $row->id,
                $row->visit_id,
                $row->file,
                $exists ? 'ADA (' . filesize($absolute) . ' B)' : 'HILANG',
                $row->url
            ));
        }

        $this->line('');
        $this->line('Foto HILANG pada sampel: ' . $missing . '/' . $rows->count());

        if ($missing > 0) {
            $legacy = public_path('uploads/visit-light');
            if (is_dir($legacy) && VisitPhotoStorage::normalize($legacy) !== VisitPhotoStorage::normalize($uploads)) {
                $this->line('Jika file masih ada di ' . $legacy . ', pindahkan isinya ke ' . $uploads . '.');
            }
        }

        $log = storage_path('logs/laravel.log');
        if (is_file($log)) {
            $this->line('');
            $this->line('Baris log terkait (5 terakhir):');
            $lines = @file($log, FILE_IGNORE_NEW_LINES) ?: [];
            $hits = array_values(array_filter($lines, function ($line) {
                return stripos($line, 'Visit Light gagal') !== false
                    || stripos($line, 'Watermark') !== false;
            }));
            foreach (array_slice($hits, -5) as $line) {
                $this->line(mb_substr($line, 0, 220));
            }
        }

        return 0;
    }
}
