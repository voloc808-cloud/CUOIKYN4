<?php

namespace App\Console\Commands;

use App\Services\OllamaRagService;
use Illuminate\Console\Command;
use Throwable;

final class BuildPimsKnowledgeIndex extends Command
{
    protected $signature = 'pims:rag-index';

    protected $description = 'Index PIMS Markdown knowledge files for local Ollama RAG';

    public function handle(OllamaRagService $assistant): int
    {
        try {
            $count = $assistant->buildIndex();
            $this->info("Đã tạo chỉ mục RAG với {$count} đoạn tài liệu.");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Không tạo được chỉ mục RAG. Hãy kiểm tra Ollama đang chạy, các model đã tải và đường dẫn tài liệu.');
            $details = $exception->getMessage();
            $this->line('Chi tiết an toàn: '.$exception::class.' — '.$details);

            return self::FAILURE;
        }
    }
}
