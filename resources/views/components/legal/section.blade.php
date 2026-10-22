{{-- Một mục trong văn bản pháp lý: số thứ tự + tiêu đề + nội dung đã định dạng sẵn --}}
@props(['id', 'no', 'title'])

<section id="{{ $id }}" data-legal-section aria-labelledby="{{ $id }}-title" class="scroll-mt-24">
    <div class="mb-4 flex items-start gap-3">
        <span class="ck-postmark h-11 w-11 shrink-0 border-rose-300 text-sm text-rose-500" aria-hidden="true">
            <span class="font-display normal-case">{{ str_pad($no, 2, '0', STR_PAD_LEFT) }}</span>
        </span>
        <h2 id="{{ $id }}-title" class="ck-heading pt-1.5 text-xl md:text-2xl">{{ $title }}</h2>
    </div>
    <div class="space-y-3 text-[15px] leading-7 text-ink/75 md:pl-14
        [&_a]:font-semibold [&_a]:text-rose-600 [&_a]:underline [&_a]:decoration-rose-200 [&_a]:underline-offset-2 hover:[&_a]:decoration-rose-500
        [&_strong]:font-semibold [&_strong]:text-ink
        [&_ul]:space-y-2 [&_ul]:pl-1 [&_ul>li]:relative [&_ul>li]:pl-5
        [&_ul>li]:before:absolute [&_ul>li]:before:left-0 [&_ul>li]:before:top-[0.7em] [&_ul>li]:before:h-1.5 [&_ul>li]:before:w-1.5 [&_ul>li]:before:rounded-full [&_ul>li]:before:bg-rose-400 [&_ul>li]:before:content-['']">
        {{ $slot }}
    </div>
</section>
