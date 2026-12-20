@extends('backend.layout.master')

@section('title', $lang === 'bn' ? 'ব্যবহার নির্দেশিকা' : 'User Guide')

@php
    $sections = [
        'en' => [
            'start'     => 'Getting started',
            'dashboard' => 'SAFE Dashboard',
            'member'    => 'Member',
            'leave'     => 'When a member leaves',
            'deposit'   => 'Deposit',
            'expense'   => 'Expense and Investment',
            'bank'      => 'Bank Profit / Ex',
            'accounts'  => 'Accounts',
            'reconcile' => 'Reconcile with a statement',
            'profit'    => 'Profit Sharing',
            'other'     => 'Other menus',
            'routines'  => 'Routines',
            'mistakes'  => 'Common mistakes and fixes',
        ],
        'bn' => [
            'start'     => 'শুরু করা',
            'dashboard' => 'SAFE Dashboard (ড্যাশবোর্ড)',
            'member'    => 'Member (সদস্য)',
            'leave'     => 'সদস্য চলে গেলে',
            'deposit'   => 'Deposit (জমা)',
            'expense'   => 'Expense ও Investment',
            'bank'      => 'Bank Profit / Ex',
            'accounts'  => 'Accounts (হিসাব)',
            'reconcile' => 'ব্যাংক স্টেটমেন্টের সাথে মিলানো',
            'profit'    => 'Profit Sharing (মুনাফা বণ্টন)',
            'other'     => 'অন্যান্য মেনু',
            'routines'  => 'নিয়মিত কাজ',
            'mistakes'  => 'সাধারণ ভুল ও সমাধান',
        ],
    ][$lang];
    // Link to a page in SAFE: menu names stay in English, as on screen.
    $go = fn ($route, $label, $params = []) => '<a href="' . e(route($route, $params)) . '">' . e($label) . '</a>';
@endphp

@section('body')
    <div class="content-wrapper">
        <section class="content-header">
            <h1>{{ $lang === 'bn' ? 'ব্যবহার নির্দেশিকা' : 'User Guide' }} <small>{{ $lang === 'bn' ? 'অ্যাডমিনদের জন্য' : 'for admins' }}</small></h1>
            <ol class="breadcrumb breadcrumbbutton">
                <div class="btn-group guide-lang" role="group" aria-label="Language">
                    <a href="{{ route('admin.guide.index', ['lang' => 'en']) }}" class="btn btn-sm {{ $lang === 'en' ? 'btn-primary' : 'btn-default' }}" lang="en">English</a>
                    <a href="{{ route('admin.guide.index', ['lang' => 'bn']) }}" class="btn btn-sm {{ $lang === 'bn' ? 'btn-primary' : 'btn-default' }}" lang="bn">বাংলা</a>
                </div>
            </ol>
        </section>

        <section class="content guide" lang="{{ $lang }}">
            <div class="row">
                {{-- CONTENTS --}}
                <div class="col-md-3">
                    <div class="box box-solid guide-toc" id="contents">
                        <div class="box-header with-border"><h3 class="box-title">{{ $lang === 'bn' ? 'সূচিপত্র' : 'Contents' }}</h3></div>
                        <div class="box-body no-padding">
                            <ul class="nav nav-pills nav-stacked">
                                @foreach ($sections as $id => $label)
                                    <li><a href="#{{ $id }}">{{ $label }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-md-9">
                    <div class="box box-primary">
                        <div class="box-body guide-body">
                            @include('Guide::guide._' . $lang)
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <a href="#contents" class="btn btn-primary guide-top"><i class="fa fa-arrow-up"></i> {{ $lang === 'bn' ? 'সূচিপত্র' : 'Contents' }}</a>
    </div>
@endsection

@push('per_page_js')
    @if ($lang === 'bn')
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;600;700&display=swap">
    @endif
    <style>
        .guide[lang="bn"], .guide[lang="bn"] h2, .guide[lang="bn"] h3, .guide[lang="bn"] h4, .guide-lang [lang="bn"] {
            font-family: 'Noto Sans Bengali', 'Source Sans Pro', sans-serif;
        }
        .guide[lang="bn"] .guide-body { line-height: 1.8; }
        .guide-body { font-size: 15px; line-height: 1.6; max-width: 860px; padding: 10px 20px 30px; }
        .guide-body h2 { margin-top: 34px; padding-top: 10px; border-top: 1px solid #eee; font-size: 22px; font-weight: 600; }
        .guide-body h3 { margin-top: 24px; font-size: 18px; font-weight: 600; }
        .guide-body h4 { margin-top: 18px; font-weight: 600; }
        .guide-body [id], #contents { scroll-margin-top: 60px; }
        .guide-body table { margin: 10px 0 16px; }
        .guide-body li { margin-bottom: 4px; }
        .guide-lang { position: relative; z-index: 2; }
        @media (min-width: 992px) { .guide-toc { position: sticky; top: 60px; } }
        /* Back to the contents: phones and tablets only, where the contents are not beside the text. */
        .guide-top { display: none; position: fixed; right: 16px; bottom: 16px; z-index: 1000;
                     padding: 10px 14px; border-radius: 22px; box-shadow: 0 2px 8px rgba(0,0,0,.25); }
        @media (max-width: 991px) { .guide-top.guide-top-on { display: inline-block; } }
        @media (max-width: 767px) {
            /* The fixed header is two rows (100px) on phones. */
            .guide-body [id], #contents { scroll-margin-top: 110px; }
            .guide-body { padding: 5px 5px 20px; font-size: 14px; }
            .guide-body table { white-space: normal; }
        }
    </style>
    <script>
        (function () {
            var btn = document.querySelector('.guide-top'), toc = document.getElementById('contents');
            if (!btn || !toc) return;
            var update = function () { btn.classList.toggle('guide-top-on', toc.getBoundingClientRect().bottom < 0); };
            window.addEventListener('scroll', update, { passive: true });
            update();
        })();
    </script>
@endpush
