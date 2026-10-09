<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser as PdfParser;

class EmissionFactorParserService
{
    public function parseFile($file, $format, $year)
    {
        switch ($format) {
            case 'pdf':
                return $this->parsePDF($file, $year);
            case 'excel':
                return $this->parseExcel($file, $year);
            case 'json':
                return $this->parseJSON($file, $year);
            case 'xml':
                return $this->parseXML($file, $year);
            default:
                throw new \Exception('Desteklenmeyen dosya formatı');
        }
    }

    protected function parsePDF($file, $year)
    {
        try {
            // PDF'i geçici olarak kaydet
            $tempPath = $file->store('temp');
            $fullPath = storage_path('app/' . $tempPath);

            // PDF parser kullan
            $parser = new PdfParser();
            $pdf = $parser->parseFile($fullPath);
            $text = $pdf->getText();

            // Geçici dosyayı sil
            Storage::delete($tempPath);

            // PDF içeriğini parse et
            $factors = $this->extractFactorsFromText($text, $year);

            return $factors;

        } catch (\Exception $e) {
            throw new \Exception('PDF parse hatası: ' . $e->getMessage());
        }
    }

    protected function extractFactorsFromText($text, $year)
    {
        $factors = [];
        
        // ETKB PDF formatını parse et
        // Örnek satır: "Elektrik Üretimi    0.442    kg CO2e/kWh"
        $lines = explode("\n", $text);
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            // Boş satırları atla
            if (empty($line)) continue;
            
            // Sayı içeren satırları ara
            if (preg_match('/(\d+[\.,]\d+)/', $line, $matches)) {
                // Kategori ve değer çıkar
                $parts = preg_split('/\s+/', $line);
                
                if (count($parts) >= 3) {
                    $value = str_replace(',', '.', $matches[1]);
                    
                    // Basit parse örneği - gerçek implementasyonda daha detaylı olmalı
                    $category = $this->extractCategory($line);
                    $subcategory = $this->extractSubcategory($line);
                    $unit = $this->extractUnit($line);
                    
                    if ($category && $value > 0) {
                        $factors[] = [
                            'category' => $category,
                            'subcategory' => $subcategory ?? $category,
                            'unit' => $unit ?? 'kWh',
                            'factor' => floatval($value),
                            'co2_factor' => floatval($value),
                            'ch4_factor' => 0,
                            'n2o_factor' => 0,
                            'year' => $year,
                        ];
                    }
                }
            }
        }
        
        return $factors;
    }

    protected function extractCategory($text)
    {
        // Elektrik, Doğalgaz, Yakıt gibi ana kategorileri tespit et
        $categories = ['Elektrik', 'Doğalgaz', 'Yakıt', 'Kömür', 'LPG'];
        
        foreach ($categories as $category) {
            if (stripos($text, $category) !== false) {
                return $category;
            }
        }
        
        return 'Diğer';
    }

    protected function extractSubcategory($text)
    {
        // Alt kategoriyi çıkar (basitleştirilmiş)
        return trim(substr($text, 0, 50));
    }

    protected function extractUnit($text)
    {
        // Birim tespit et
        $units = ['kWh', 'kg', 'm³', 'litre', 'ton', 'km'];
        
        foreach ($units as $unit) {
            if (stripos($text, $unit) !== false) {
                return $unit;
            }
        }
        
        return 'kWh';
    }

    protected function parseExcel($file, $year)
    {
        // Excel parsing için PHPSpreadsheet kullanılacak
        throw new \Exception('Excel parsing henüz implement edilmedi');
    }

    protected function parseJSON($file, $year)
    {
        try {
            $content = file_get_contents($file->path());
            $data = json_decode($content, true);
            
            // JSON'dan faktörleri çıkar
            return $this->processJSONData($data, $year);
        } catch (\Exception $e) {
            throw new \Exception('JSON parse hatası: ' . $e->getMessage());
        }
    }

    protected function parseXML($file, $year)
    {
        try {
            $xml = simplexml_load_file($file->path());
            
            // XML'den faktörleri çıkar
            return $this->processXMLData($xml, $year);
        } catch (\Exception $e) {
            throw new \Exception('XML parse hatası: ' . $e->getMessage());
        }
    }

    protected function processJSONData($data, $year)
    {
        $factors = [];
        // JSON'a göre implement et
        return $factors;
    }

    protected function processXMLData($xml, $year)
    {
        $factors = [];
        // XML'e göre implement et
        return $factors;
    }
}

