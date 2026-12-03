@extends('layouts.app')

@section('title')
    PDF dengan Catatan
@endsection

@section('content')
<div class="content mt-10 pt-10">
    <div class="mb-6">
        <a href="{{ route('open-pdf') }}" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded">
            ← Kembali
        </a>
        <button onclick="window.print()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded ml-2">
            🖨️ Cetak / Print to PDF
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- PDF Area -->
        <div class="lg:col-span-2">
            <div class="bg-white p-4 rounded shadow-lg print:p-0 print:shadow-none">
                <iframe 
                    src="{{ $pdfUrl }}" 
                    class="w-full h-screen rounded"
                    style="border: 1px solid #ddd;">
                </iframe>
            </div>
        </div>

        <!-- Notes Sidebar -->
        <div class="bg-white p-4 rounded shadow-lg print:hidden">
            <h3 class="text-lg font-bold mb-4">📝 Catatan ({{ count($notes) }})</h3>
            
            @if(empty($notes))
                <p class="text-gray-500">Tidak ada catatan</p>
            @else
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    @foreach($notes as $index => $note)
                        <div class="bg-yellow-50 p-3 rounded border-l-4 border-yellow-400">
                            <div class="flex items-start gap-2">
                                <span class="inline-block bg-yellow-300 text-gray-900 text-xs font-bold px-2 py-1 rounded min-w-fit">
                                    #{{ $index + 1 }}
                                </span>
                                <div class="flex-1 text-sm">
                                    <p class="font-semibold text-gray-800">{{ $note['text'] }}</p>
                                    <p class="text-xs text-gray-600 mt-1">
                                        📄 Hal: {{ $note['page'] ?? 1 }}
                                    </p>
                                    <p class="text-xs text-gray-600">
                                        🕐 {{ $note['timestamp'] ?? '-' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<style media="print">
    .print\:hidden {
        display: none;
    }
    
    body {
        margin: 0;
        padding: 0;
    }
    
    .content {
        margin: 0;
        padding: 0;
    }
    
    .grid {
        display: block;
    }
    
    iframe {
        page-break-after: always;
    }
</style>
@endsection
