<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    /** Odeme sayfasi ve odeme: yalnizca faturanin kendi hastasi. */
    public function pay(User $user, Invoice $invoice): bool
    {
        return $this->ownedByPatient($user, $invoice);
    }

    /** PDF indirme: yalnizca faturanin kendi hastasi. */
    public function view(User $user, Invoice $invoice): bool
    {
        return $this->ownedByPatient($user, $invoice);
    }

    private function ownedByPatient(User $user, Invoice $invoice): bool
    {
        $patient = $user->role === 'patient' ? $user->patient : null;

        return $patient !== null && $invoice->appointment?->patient_id === $patient->id;
    }
}
