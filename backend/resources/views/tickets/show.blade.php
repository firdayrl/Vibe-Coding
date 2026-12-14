@extends('layouts.app')
@section('title', 'Tiket Saya - CampusEvent')
@section('content')
<section class="relative isolate flex min-h-[calc(100vh-4rem)] items-center overflow-hidden bg-gradient-to-br from-[#25134D] via-[#452080] to-[#301665] px-4 py-10 sm:py-14">
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top,rgba(185,164,245,0.24),transparent_58%)]"></div>
    <div class="pointer-events-none absolute -bottom-48 -right-32 size-[28rem] rounded-full bg-coral-500/10 blur-3xl"></div>
    <div class="pointer-events-none absolute -left-32 top-1/3 size-72 rounded-full bg-violet-400/10 blur-3xl"></div>
    <div id="ticket-detail" data-ticket-id="{{ $ticketId }}" class="relative mx-auto w-full max-w-[27rem]"></div>
</section>
@endsection
