{{-- İlk ziyarette (oturum başına bir kez) logonun kapısından geçiş. Atlanabilir; hareketi azalt tercihinde ve JS yokken hiç görünmez. --}}
@php($letters = str_split('morfik'))
<div id="mp-intro" class="mp-intro" hidden>
    <div class="mp-intro-bg" aria-hidden="true">
        <span class="mp-rays a"></span><span class="mp-rays b"></span><span class="mp-halo"></span>
        @foreach (range(1, 18) as $k)<span class="mp-ember" style="--x: {{ 6 + (($k * 41) % 88) }}%; --s: {{ 3 + ($k % 4) }}px; --d: {{ 3.2 + ($k % 5) * 0.6 }}s; --w: {{ ($k * 0.31) % 2.4 }}s; --dx: {{ (($k * 57) % 100) - 50 }}px"></span>@endforeach
    </div>
    <div class="mp-intro-stage" aria-hidden="true">
        <img src="{{ asset('img/logo-icon.png') }}" alt="" class="mp-icon" width="250" height="290">
        <p class="mp-word"><span class="mp-w">morfik</span><span class="mp-dot">.</span><span class="mp-w">portal</span></p>
        <p class="mp-tag">{{ setting('site.tagline', __('Kendine yeni bir kapı aç.')) }}</p>
    </div>
    <span class="mp-flash" aria-hidden="true"></span>
    <button type="button" class="mp-intro-skip" id="mp-intro-skip">{{ __('Girişi geç') }}</button>
</div>
<style>
.mp-intro{position:fixed;inset:0;z-index:100;display:grid;place-items:center;overflow:hidden;background:var(--color-paper);transition:opacity .7s ease}
.mp-intro[hidden]{display:none}
.mp-intro.is-leaving{opacity:0;pointer-events:none}
.mp-intro-bg{position:absolute;inset:0;pointer-events:none}
.mp-rays,.mp-halo{position:absolute;left:50%;top:48%;border-radius:50%;transform:translate(-50%,-50%)}
.mp-rays{width:190vmax;height:190vmax;opacity:0;-webkit-mask-image:radial-gradient(circle,#000 0,transparent 38%);mask-image:radial-gradient(circle,#000 0,transparent 38%);animation:mp-rays-in 1.4s ease .2s forwards}
.mp-rays.a{background:repeating-conic-gradient(from 0deg,rgb(245 154 44/.0) 0 8deg,rgb(245 154 44/.34) 11deg,rgb(245 154 44/0) 15deg 30deg)}
.mp-rays.b{background:repeating-conic-gradient(from 10deg,rgb(255 255 255/0) 0 12deg,rgb(255 214 150/.55) 15deg,rgb(255 255 255/0) 19deg 40deg);animation-name:mp-rays-in-b}
.mp-rays.a::after{content:'';position:absolute;inset:0;animation:mp-spin 40s linear infinite}
.mp-halo{width:min(80vmin,620px);height:min(80vmin,620px);background:radial-gradient(circle,rgb(255 214 150/.85) 0,rgb(245 154 44/.35) 38%,rgb(245 154 44/0) 68%);opacity:0;animation:mp-halo 3.4s ease .1s forwards}
.mp-intro-stage{position:relative;display:grid;justify-items:center;gap:.5rem}
.mp-icon{width:min(54vw,250px);height:auto;opacity:0;transform:scale(.78) translateY(14px);transform-origin:50% 47%;filter:drop-shadow(0 0 0 rgb(245 154 44/0));animation:mp-icon-in 1s cubic-bezier(.2,.8,.2,1) .15s forwards,mp-glow 2s ease-in-out .9s 1,mp-dive 1s cubic-bezier(.75,0,.25,1) 2.9s forwards}
.mp-word{display:flex;align-items:baseline;font-size:clamp(2rem,9vw,3.4rem);font-weight:800;letter-spacing:-.02em;color:var(--color-brand);line-height:1;margin-top:.4rem;animation:mp-fadeout .35s ease 3.05s forwards}
.mp-w,.mp-dot{opacity:0;transform:translateY(.4em);display:inline-block;animation:mp-letter .6s cubic-bezier(.2,.8,.2,1) forwards}
.mp-w:first-child{animation-delay:1.1s}.mp-dot{color:var(--color-accent);animation-delay:1.35s}.mp-dot+.mp-w{animation-delay:1.5s}
.mp-tag{color:var(--color-muted);font-size:clamp(1rem,3.6vw,1.2rem);opacity:0;animation:mp-letter .7s ease 1.9s forwards,mp-fadeout .35s ease 3.05s forwards}
.mp-flash{position:absolute;left:50%;top:48%;width:20px;height:20px;margin:-10px;border-radius:50%;background:radial-gradient(circle,#fff,#ffe2b4 60%,#f59a2c);opacity:0;transform:scale(1);animation:mp-flash 1s cubic-bezier(.75,0,.25,1) 3.1s forwards}
.mp-ember{position:absolute;left:var(--x);bottom:18%;width:var(--s);height:var(--s);border-radius:50%;background:#f59a2c;box-shadow:0 0 10px 2px rgb(245 154 44/.7);opacity:0;animation:mp-up var(--d) ease-in var(--w) infinite}
.mp-intro-skip{position:absolute;right:1rem;bottom:1rem;z-index:2;border:1px solid var(--color-line-strong);background:var(--color-surface);border-radius:8px;padding:.6rem 1rem;font-size:.9rem;color:var(--color-ink)}
.mp-intro-skip:hover{border-color:var(--color-ink)}
@keyframes mp-icon-in{to{opacity:1;transform:none}}
@keyframes mp-glow{50%{filter:drop-shadow(0 0 38px rgb(245 154 44/.9))}}
@keyframes mp-dive{to{transform:scale(16);opacity:1}}
@keyframes mp-rays-in{to{opacity:1}}@keyframes mp-rays-in-b{to{opacity:.8}}
@keyframes mp-halo{20%{opacity:1}80%{opacity:.9}100%{opacity:.9;transform:translate(-50%,-50%) scale(1.5)}}
@keyframes mp-letter{to{opacity:1;transform:none}}
@keyframes mp-fadeout{to{opacity:0}}
@keyframes mp-flash{20%{opacity:.9}100%{opacity:1;transform:scale(160)}}
@keyframes mp-up{0%{transform:translate(0,0) scale(.7);opacity:0}15%{opacity:.95}100%{transform:translate(var(--dx),-52vh) scale(.15);opacity:0}}
@keyframes mp-spin{to{transform:rotate(360deg)}}
.mp-rays.b{animation:mp-rays-in-b 1.4s ease .2s forwards,mp-spin 30s linear infinite reverse}
.mp-rays.a{animation:mp-rays-in 1.4s ease .2s forwards,mp-spin 22s linear infinite}
</style>
<script>
(function () {
    var el = document.getElementById('mp-intro');
    try {
        if (!el || sessionStorage.getItem('mp_intro') || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { if (el) el.remove(); return; }
        sessionStorage.setItem('mp_intro', '1');
    } catch (e) { if (el) el.remove(); return; }
    el.hidden = false;
    document.documentElement.style.overflow = 'hidden';
    var done = false;
    function close() {
        if (done) return; done = true;
        el.classList.add('is-leaving');
        document.documentElement.style.overflow = '';
        setTimeout(function () { el.remove(); }, 900);
    }
    document.getElementById('mp-intro-skip').addEventListener('click', close);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    setTimeout(close, 3750);
})();
</script>
