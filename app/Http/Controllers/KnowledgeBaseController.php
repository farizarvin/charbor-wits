<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeBase;
use Illuminate\Http\Request;
use Smalot\PdfParser\Parser;

class KnowledgeBaseController extends Controller
{
    public function index()
    {
        return \Inertia\Inertia::render('KnowledgeBase');
    }

    public function data()
    {
        return response()->json(KnowledgeBase::forUser(auth()->id())->latest()->get());
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'   => 'required|string|max:255',
            'content' => 'required|string',
            'type'    => 'required|string',
        ]);

        $validated['user_id'] = auth()->id();
        $item = KnowledgeBase::create($validated);
        return response()->json($item);
    }

    public function uploadPdf(Request $request)
    {
        $request->validate([
            'pdf'   => 'required|file|mimes:pdf|max:10240',
            'title' => 'nullable|string|max:255',
        ]);

        try {
            $file    = $request->file('pdf');
            $title   = $request->input('title') ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $parser  = new Parser();
            $pdf     = $parser->parseFile($file->getRealPath());
            $rawText = $pdf->getText();
            $content = $this->cleanText($rawText);

            if (empty(trim($content))) {
                return response()->json(['error' => 'PDF tidak mengandung teks yang dapat diekstrak.'], 422);
            }

            $chunks = $this->splitIntoChunks($content, 3000);
            $items  = [];
            $userId = auth()->id();

            foreach ($chunks as $i => $chunk) {
                $chunkTitle = count($chunks) > 1 ? "{$title} (Part " . ($i + 1) . ")" : $title;
                $items[] = KnowledgeBase::create([
                    'user_id' => $userId,
                    'title'   => $chunkTitle,
                    'content' => $chunk,
                    'type'    => 'pdf',
                ]);
            }

            return response()->json([
                'message' => 'PDF berhasil diproses. ' . count($items) . ' entri ditambahkan.',
                'items'   => $items,
                'chunks'  => count($items),
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('PDF Upload Error: ' . $e->getMessage());
            return response()->json(['error' => 'Gagal memproses PDF: ' . $e->getMessage()], 500);
        }
    }

    public function update(Request $request, KnowledgeBase $knowledgeBase)
    {
        $validated = $request->validate([
            'title'   => 'required|string|max:255',
            'content' => 'required|string',
            'type'    => 'required|string',
        ]);

        $knowledgeBase->update($validated);
        return response()->json($knowledgeBase);
    }

    public function destroy(KnowledgeBase $knowledgeBase)
    {
        $knowledgeBase->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }

    private function cleanText(string $text): string
    {
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/[^\x20-\x7E\x{00C0}-\x{024F}\n]/u', ' ', $text);
        return trim($text);
    }

    private function splitIntoChunks(string $text, int $maxLength): array
    {
        if (strlen($text) <= $maxLength) {
            return [$text];
        }

        $chunks     = [];
        $paragraphs = preg_split('/\n{2,}/', $text);
        $current    = '';

        foreach ($paragraphs as $paragraph) {
            if (strlen($current) + strlen($paragraph) + 2 > $maxLength && !empty($current)) {
                $chunks[]  = trim($current);
                $current   = $paragraph;
            } else {
                $current .= ($current ? "\n\n" : '') . $paragraph;
            }
        }

        if (!empty(trim($current))) {
            $chunks[] = trim($current);
        }

        return $chunks ?: [$text];
    }
}
