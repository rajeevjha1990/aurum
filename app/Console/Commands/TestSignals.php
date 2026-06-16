<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Trading\SignalGenerator;

class TestSignals extends Command
{
    protected $signature = 'aurum:test-signals';
    protected $description = 'Test signal generation on all timeframes';

    public function handle()
    {
        $gen = new SignalGenerator();
        
        foreach (['M1', 'M5', 'M15', 'H1'] as $tf) {
            $this->info("\n--- $tf ---");
            $result = $gen->generate('XAUUSDc', $tf);
            $this->line('Status: ' . ($result['status'] ?? 'unknown'));
            
            if (isset($result['direction'])) {
                $this->line('Direction: ' . $result['direction']);
                $this->line('Entry: $' . ($result['entry_price'] ?? 'N/A'));
                $this->line('SL: $' . ($result['sl_price'] ?? 'N/A'));
                $this->line('TP: $' . ($result['tp_price'] ?? 'N/A'));
                $this->line('Confidence: ' . ($result['confidence'] ?? 'N/A') . '%');
                $this->line('R:R: ' . ($result['rr_ratio'] ?? 'N/A'));
                $this->line('Reason: ' . ($result['reason'] ?? 'N/A'));
            }
            if (isset($result['message'])) {
                $this->line('Message: ' . $result['message']);
            }
            if (isset($result['reason']) && !isset($result['direction'])) {
                $this->line('Reason: ' . $result['reason']);
            }
        }
    }
}
