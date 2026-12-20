<?php

namespace App\Modules\Guide\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class GuideController extends Controller
{
    public const LANGUAGES = ['en', 'bn'];

    /**
     * The admin user guide in English or Bangla (?lang=en|bn, remembered for the session):
     * how to use each menu, and the monthly / year-end routines.
     */
    public function index(Request $request)
    {
        $lang = $request->query('lang');
        if (in_array($lang, self::LANGUAGES, true)) {
            session(['guide_lang' => $lang]);
        } else {
            $lang = in_array(session('guide_lang'), self::LANGUAGES, true) ? session('guide_lang') : 'en';
        }

        return view('Guide::guide.index', compact('lang'));
    }
}
