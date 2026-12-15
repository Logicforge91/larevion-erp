@php
    $spectrumLinks = [
        ['admissions', 'Explore admissions', '#5B5BD6', '#4446B8', 'Admissions'],
        ['academics', 'Explore academics', '#0B7168', '#0B7168', 'Academics'],
        ['fees', 'Explore fees & accounting', '#B47A1E', '#8A5F14', 'Fees'],
        ['hr-payroll', 'Explore HR & payroll', '#1B7FA8', '#146482', 'HR & payroll'],
        ['library-transport', 'Explore library & transport', '#1E7A4F', '#17623F', 'Library & transport'],
        ['communication', 'Explore communication', '#174B80', '#174B80', 'Communication'],
    ];
@endphp
<nav class="home-spectrum-ribbon home-spectrum" aria-label="Explore EduNexa features">
    @foreach ($spectrumLinks as $link)
        <a class="home-spectrum-ribbon__segment" style="--ribbon-accent:{{ $link[2] }};--ribbon-ink:{{ $link[3] }}" href="{{ route('website.feature', $link[0]) }}" aria-label="{{ $link[1] }}"><span aria-hidden="true">{{ $link[4] }}</span></a>
    @endforeach
</nav>
