<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use PDF;

class QRController extends Controller
{
    public function generateQrCode($user_id) 
    {
        $user = User::where('id', $user_id)->first();
        // $qr = base64_encode(QrCode::size(180)->generate('MECARD:ARCOX;NAME: '.$user->name.';ADDRESS:Xalapa Ver;TEL: '.$user->phone.';EMAIL: '.$user->email.';'));
        $qr = base64_encode(QrCode::size(180)->generate($user->id));
        $pdf = PDF::loadView('qrClient', compact('qr'));
        return $pdf->stream();
    }
}
