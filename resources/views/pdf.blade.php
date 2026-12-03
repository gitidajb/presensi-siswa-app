@extends('layouts.app')

@section('title')
    PDF Viewer
@endsection

@section('content')
<div class="content mt-10 pt-10">
    <div class="grid grid-cols-3 gap-4">
        <!-- Canvas Area -->
        <div class="col-span-2 flex flex-col">
            <!-- Page Navigation -->
            <div class="flex items-center justify-between mb-4 bg-gray-100 dark:bg-gray-700 p-3 rounded">
                <button id="prev-page-btn" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded font-semibold">
                    ← Sebelumnya
                </button>
                <div class="text-center">
                    <span class="font-bold">Halaman <span id="current-page">1</span> dari <span id="total-pages">0</span></span>
                    <input type="number" id="page-input" min="1" max="1" value="1" class="ml-3 w-16 px-2 py-1 border border-gray-300 dark:border-gray-500 rounded dark:bg-gray-600 dark:text-white" />
                </div>
                <button id="next-page-btn" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded font-semibold">
                    Selanjutnya →
                </button>
            </div>
            
            <!-- Canvas -->
            <div style="position: relative; flex: 1; overflow: auto;">
                <canvas id="pdf-canvas" width="800" height="600" style="border: 1px solid #ddd; background: white; box-shadow: 0 4px 6px rgba(0,0,0,0.1); width: 100%; height: auto; display: block;"></canvas>
            </div>
        </div>
        
        <!-- Notes Sidebar -->
        <div class="dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 h-full flex flex-col">
            <h3 class="font-bold mb-3">Catatan Halaman <span id="note-page">1</span></h3>
            <div id="notes-list" class="space-y-2 text-sm flex-1 overflow-y-auto">
                <p class="text-gray-500 dark:text-gray-400">Belum ada catatan</p>
            </div>
            <button id="save-pdf-btn" class="mt-4 w-full bg-success text-white py-2 px-3 rounded font-bold text-sm">
                💾 Simpan PDF
            </button>
        </div>
    </div>
</div>
@endsection


@section('js')
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

document.addEventListener('DOMContentLoaded', function() {
    const canvas = document.getElementById('pdf-canvas');
    const ctx = canvas.getContext('2d');
    const pdfPath = '{{ $fileUrl }}';
    const notesList = document.getElementById('notes-list');
    const notePage = document.getElementById('note-page');

    let pdfDoc = null;
    let currentPage = 1;
    let pageScale = 1.5;
    let notes = JSON.parse(localStorage.getItem('pdf-notes') || '[]');
    let draggingNoteId = null;
    let offsetX = 0;
    let offsetY = 0;
    let isRendering = false;
    let renderQueued = false;

    // Load PDF
    async function loadPdf() {
        
        try {
            console.log('Loading PDF from:', pdfPath);
            pdfDoc = await pdfjsLib.getDocument(pdfPath).promise;
            console.log('PDF loaded, pages:', pdfDoc.numPages);
            document.getElementById('total-pages').textContent = pdfDoc.numPages;
            document.getElementById('page-input').max = pdfDoc.numPages;
            renderPage(currentPage);
        } catch (error) {
            console.error('Error loading PDF:', error);
            alert('Gagal memuat PDF: ' + error.message);
        }
    }

    // Render Page
    async function renderPage(pageNum) {
        try {
            const page = await pdfDoc.getPage(pageNum);
            const viewport = page.getViewport({ scale: pageScale });
            
            canvas.width = viewport.width;
            canvas.height = viewport.height;

            const renderContext = {
                canvasContext: ctx,
                viewport: viewport
            };

            await page.render(renderContext).promise;
            console.log('Page rendered:', pageNum);
            document.getElementById('current-page').textContent = pageNum;
            document.getElementById('page-input').value = pageNum;
            drawNotes();
        } catch (error) {
            console.error('Error rendering page:', error);
        }
    }

    // Right Click Context Menu
    canvas.addEventListener('contextmenu', function(e) {
        e.preventDefault();
        const noteText = prompt('Masukkan catatan:');
        if (noteText) {
            const rect = canvas.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            const newNote = {
                id: Date.now(),
                text: noteText,
                page: currentPage,
                x: x,
                y: y,
                timestamp: new Date().toLocaleString('id-ID'),
            };

            notes.push(newNote);
            localStorage.setItem('pdf-notes', JSON.stringify(notes));
            console.log('Note saved:', newNote);
            drawNotes();
        }
    });

    // Draw notes on canvas
    function drawNotes() {
        // Only re-render PDF if not already rendering and not dragging
        if (!isRendering && !draggingNoteId) {
            renderPageContent();
        }
        
        drawNotesLayer();
    }

    // Draw only the notes layer on top (without clearing PDF)
    function drawNotesLayer() {
        const pageNotes = notes.filter(n => n.page === currentPage);
        pageNotes.forEach((note, idx) => {
            // Draw marker circle
            ctx.fillStyle = '#FFD700';
            ctx.strokeStyle = '#FFA500';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.arc(note.x, note.y, 15, 0, Math.PI * 2);
            ctx.fill();
            ctx.stroke();

            // Draw note number in circle
            ctx.fillStyle = '#000';
            ctx.font = 'bold 12px Arial';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(idx + 1, note.x, note.y);

            // Draw text label below marker
            ctx.fillStyle = 'rgba(0, 0, 0, 0.8)';
            ctx.font = '11px Arial';
            ctx.textAlign = 'left';
            ctx.textBaseline = 'top';
            
            // Draw text background
            const textMetrics = ctx.measureText(note.text.substring(0, 30));
            const boxWidth = textMetrics.width + 10;
            const boxHeight = 18;
            ctx.fillStyle = 'rgba(255, 255, 200, 0.9)';
            ctx.fillRect(note.x + 20, note.y - 10, boxWidth, boxHeight);
            
            // Draw border
            ctx.strokeStyle = '#FFA500';
            ctx.lineWidth = 1;
            ctx.strokeRect(note.x + 20, note.y - 10, boxWidth, boxHeight);
            
            // Draw text
            ctx.fillStyle = '#000';
            ctx.font = '11px Arial';
            ctx.fillText(note.text.substring(0, 30), note.x + 25, note.y - 4);
        });
        renderNotesList();
    }

    // Render just the PDF content without notes
    async function renderPageContent() {
        if (isRendering) return;
        isRendering = true;
        
        try {
            const page = await pdfDoc.getPage(currentPage);
            const viewport = page.getViewport({ scale: pageScale });
            
            canvas.width = viewport.width;
            canvas.height = viewport.height;

            const renderContext = {
                canvasContext: ctx,
                viewport: viewport
            };

            await page.render(renderContext).promise;
            // Draw notes after PDF render complete
            drawNotesLayer();
        } catch (error) {
            console.error('Error rendering page content:', error);
        } finally {
            isRendering = false;
        }
    }

    // Render notes list sidebar
    function renderNotesList() {
        const pageNotes = notes.filter(n => n.page === currentPage);
        notePage.textContent = currentPage;
        
        if (pageNotes.length === 0) {
            notesList.innerHTML = '<p class="text-gray-500 dark:text-gray-400">Belum ada catatan</p>';
            return;
        }

        notesList.innerHTML = pageNotes.map((note, idx) => `
            <div class="bg-yellow-50 dark:bg-gray-700 p-3 rounded border-l-4 border-yellow-400 group hover:shadow-md transition">
                <div class="flex justify-between items-start gap-2">
                    <div class="flex-1">
                        <span class="inline-block bg-yellow-300 text-gray-900 text-xs font-bold px-1.5 py-0.5 rounded">${idx + 1}</span>
                        <p class="text-xs text-gray-700 dark:text-gray-200 mt-1 break-words">${note.text}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">${note.timestamp}</p>
                    </div>
                    <div class="flex gap-1.5">
                        <button onclick="editNote(${note.id})" class="bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-200 hover:bg-blue-200 dark:hover:bg-blue-800 px-2 py-1 rounded text-xs font-semibold transition">
                            ✎ Edit
                        </button>
                        <button onclick="deleteNote(${note.id})" class="bg-red-100 dark:bg-red-900 text-red-700 dark:text-red-200 hover:bg-red-200 dark:hover:bg-red-800 px-2 py-1 rounded text-xs font-semibold transition">
                            🗑 Hapus
                        </button>
                    </div>
                </div>
            </div>
        `).join('');
    }

    window.deleteNote = function(id) {
        notes = notes.filter(n => n.id !== id);
        localStorage.setItem('pdf-notes', JSON.stringify(notes));
        drawNotes();
    }

    window.editNote = function(id) {
        const note = notes.find(n => n.id === id);
        if (note) {
            const newText = prompt('Edit catatan:', note.text);
            if (newText !== null && newText.trim()) {
                note.text = newText.trim();
                localStorage.setItem('pdf-notes', JSON.stringify(notes));
                drawNotes();
            }
        }
    }

    // Drag note on canvas
    canvas.addEventListener('mousedown', function(e) {
        const rect = canvas.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;

        const pageNotes = notes.filter(n => n.page === currentPage);
        for (let note of pageNotes) {
            const distance = Math.sqrt((x - note.x) ** 2 + (y - note.y) ** 2);
            if (distance < 20) {
                draggingNoteId = note.id;
                offsetX = x - note.x;
                offsetY = y - note.y;
                canvas.style.cursor = 'grabbing';
                break;
            }
        }
    });

    canvas.addEventListener('mousemove', function(e) {
        const rect = canvas.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;

        if (draggingNoteId) {
            const note = notes.find(n => n.id === draggingNoteId);
            if (note) {
                note.x = x - offsetX;
                note.y = y - offsetY;
                // Only redraw notes layer, keep PDF intact
                if (!renderQueued) {
                    renderQueued = true;
                    requestAnimationFrame(() => {
                        drawNotesLayer();
                        renderQueued = false;
                    });
                }
            }
        } else {
            // Check if hovering over note
            const pageNotes = notes.filter(n => n.page === currentPage);
            let hovering = false;
            for (let note of pageNotes) {
                const distance = Math.sqrt((x - note.x) ** 2 + (y - note.y) ** 2);
                if (distance < 20) {
                    hovering = true;
                    break;
                }
            }
            canvas.style.cursor = hovering ? 'grab' : 'crosshair';
        }
    });

    canvas.addEventListener('mouseup', function() {
        if (draggingNoteId) {
            localStorage.setItem('pdf-notes', JSON.stringify(notes));
            draggingNoteId = null;
            canvas.style.cursor = 'crosshair';
            // Re-render PDF + notes after drag complete
            renderPageContent();
        }
    });

    // Save PDF button
    document.getElementById('save-pdf-btn').addEventListener('click', function() {
        if (notes.length === 0) {
            alert('Tambahkan catatan terlebih dahulu');
            return;
        }

        const btn = this;
        btn.disabled = true;
        btn.textContent = '⏳ Memproses...';

        const notesData = {
            filePath: '{{ $filePath }}',
            notes: notes
        };

        fetch('{{ route("pdf.generate") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(notesData)
        })
        .then(response => {
            if (!response.ok) {
                return response.text().then(text => {
                    throw new Error(`HTTP Error: ${response.status} - ${text}`);
                });
            }
            return response.json();
        })
        .then(data => {
            console.log('Server response:', data);
            
            if (data.status === 'success') {
                // Create notes summary
                let notesSummary = 'CATATAN PDF:\n\n';
                notes.forEach((note, idx) => {
                    notesSummary += `${idx + 1}. ${note.text}\n   Halaman: ${note.page}\n   Waktu: ${note.timestamp}\n\n`;
                });
                
                // Extract filename without extension
                const filename = data.filename.replace('.pdf', '');
                const viewUrl = '/dapuradmin/view-pdf/' + filename;
                
                alert('✅ PDF berhasil dibuat!\n\n' + notesSummary + '\nKlik OK untuk melihat PDF dengan catatan');
                
                // Open view page to show PDF with notes
                window.location.href = viewUrl;

                // Clear notes after success
                localStorage.removeItem('pdf-notes');
                notes = [];
                drawNotes();
            } else {
                alert('❌ Error: ' + (data.message || 'Gagal membuat PDF'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('❌ Error: ' + error.message);
        })
        .finally(() => {
            btn.disabled = false;
            btn.textContent = '💾 Simpan PDF';
        });
    });

    // Keyboard Navigation
    document.addEventListener('keydown', function(e) {
        if (e.key === 'ArrowLeft' && currentPage > 1) {
            currentPage--;
            renderPage(currentPage);
        } else if (e.key === 'ArrowRight' && pdfDoc && currentPage < pdfDoc.numPages) {
            currentPage++;
            renderPage(currentPage);
        }
    });

    // Page Navigation Buttons
    document.getElementById('prev-page-btn').addEventListener('click', function() {
        if (currentPage > 1) {
            currentPage--;
            renderPage(currentPage);
        }
    });

    document.getElementById('next-page-btn').addEventListener('click', function() {
        if (pdfDoc && currentPage < pdfDoc.numPages) {
            currentPage++;
            renderPage(currentPage);
        }
    });

    // Page input field
    document.getElementById('page-input').addEventListener('change', function() {
        const pageNum = parseInt(this.value);
        if (pageNum >= 1 && pdfDoc && pageNum <= pdfDoc.numPages) {
            currentPage = pageNum;
            renderPage(currentPage);
        } else {
            this.value = currentPage;
        }
    });

    loadPdf();
});
</script>

<style>
#pdf-canvas {
    cursor: crosshair;
}
</style>


