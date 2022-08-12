<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use PDF;

class QRController extends Controller
{
    public function generateQrCode() 
    {
        $qr = base64_encode(QrCode::size(180)->generate('MECARD:ARCOX;NAME: '.Auth::user()->name.';ADDRESS:Xalapa Ver;TEL: 555-555-5555;EMAIL: '.Auth::user()->email.';'));
        $pdf = PDF::loadView('qrClient', compact('qr'));
        return $pdf->stream();
    }
}
