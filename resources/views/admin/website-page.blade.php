@extends('layouts.admin')
@section('title', 'تعديل '.$page['path'])
@section('content')
<div class="row" style="align-items:center">
  <h2 style="margin:0;flex:1">تعديل الصفحة <a href="{{ $page['path'] }}" target="_blank" dir="ltr" style="font-size:16px">{{ $page['path'] }} ↗</a></h2>
  <a href="{{ route('admin.website') }}" style="flex:0;white-space:nowrap">→ كل الصفحات</a>
  @if($page['history'])
  <form method="post" action="{{ route('admin.website.page.undo') }}" style="flex:0">@csrf<input type="hidden" name="path" value="{{ $page['path'] }}">
    <button class="secondary" style="white-space:nowrap">↶ تراجع عن آخر حفظ</button></form>
  @endif
</div>

<form method="post" action="{{ route('admin.website.page.save') }}" enctype="multipart/form-data">@csrf
<input type="hidden" name="path" value="{{ $page['path'] }}">
<div class="card">
  <h3 style="margin-top:0">الظهور في جوجل</h3>
  <label>عنوان الصفحة (يظهر في نتائج البحث وتبويب المتصفح)</label>
  <input name="title" value="{{ $page['title'] }}" maxlength="160">
  <label>الوصف (يظهر تحت العنوان في جوجل، يُفضّل 140 إلى 160 حرفاً)</label>
  <textarea name="description" rows="2" maxlength="320">{{ $page['description'] }}</textarea>
</div>

@if($page['images'])
<div class="card">
  <h3 style="margin-top:0">الصور</h3>
  <div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(230px,1fr))">
  @foreach($page['images'] as $i => $img)
    <div style="border:1px solid var(--line);border-radius:8px;padding:8px">
      <img src="{{ $img['src'] }}" alt="" style="width:100%;height:130px;object-fit:cover;border-radius:6px;background:#eee">
      <label>{{ $img['kind'] === 'bg' ? 'صورة الخلفية أعلى الصفحة' : 'استبدال الصورة' }}</label>
      <input type="file" name="images[{{ $i }}][file]" accept="image/jpeg,image/png,image/webp">
      @if($img['kind'] === 'img')<label>وصف الصورة (لجوجل والمكفوفين)</label><input name="images[{{ $i }}][alt]" value="{{ $img['alt'] }}">@endif
    </div>
  @endforeach
  </div>
  <p class="muted">يُفضّل صور WebP أو JPG بعرض 1600 بكسل تقريباً وحجم أقل من 400 كيلوبايت حتى يبقى الموقع سريعاً.</p>
</div>
@endif

<div class="card">
  <h3 style="margin-top:0">النصوص</h3>
  <p class="muted">بالترتيب كما تظهر في الصفحة من الأعلى للأسفل.</p>
  @foreach($page['texts'] as $i => $t)
    <label>{{ $t['label'] }}</label>
    @if(mb_strlen($t['text']) > 70 || $t['tag'] === 'p')
      <textarea name="texts[{{ $i }}]" rows="{{ min(8, max(2, intdiv(mb_strlen($t['text']), 90) + 1)) }}" @style(['font-weight:bold' => in_array($t['tag'], ['h1','h2','h3'])])>{{ $t['text'] }}</textarea>
    @else
      <input name="texts[{{ $i }}]" value="{{ $t['text'] }}" @style(['font-weight:bold;font-size:17px' => in_array($t['tag'], ['h1','h2']), 'font-weight:bold' => $t['tag'] === 'h3'])>
    @endif
  @endforeach
</div>
<p style="position:sticky;bottom:0;background:var(--bg);padding:10px 0;margin:0"><button>حفظ ونشر على الموقع</button></p>
</form>
@endsection
