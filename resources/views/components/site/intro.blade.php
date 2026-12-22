{{-- İlk ziyarette (oturum başına bir kez) logodaki kapının açılması. Atlanabilir; hareketi azalt tercihinde ve JS yokken hiç görünmez. --}}
<div id="mp-intro" class="mp-intro" hidden>
    <div class="mp-intro-stage" aria-hidden="true">
        <div class="mp-door">
            <span class="mp-door-light"></span>
            <span class="mp-leaf l"></span><span class="mp-leaf r"></span>
        </div>
        <img src="{{ asset('img/logo-compact.png') }}" alt="" class="mp-intro-logo" width="220" height="60">
    </div>
    <button type="button" class="mp-intro-skip" id="mp-intro-skip">{{ __('Girişi geç') }}</button>
</div>
<style>
.mp-intro{position:fixed;inset:0;z-index:100;display:grid;place-items:center;background:var(--color-paper);transition:opacity .6s ease .1s}
.mp-intro[hidden]{display:none}
.mp-intro.is-leaving{opacity:0;pointer-events:none}
.mp-intro-stage{display:grid;justify-items:center;gap:1.75rem}
.mp-door{position:relative;width:min(34vw,150px);aspect-ratio:4/5;border-radius:999px 999px 4px 4px;overflow:hidden;background:#14181f;box-shadow:0 0 0 7px #14181f,0 30px 50px -24px rgb(20 24 31/.5);animation:mp-zoom .9s cubic-bezier(.7,0,.25,1) 1.75s forwards}
.mp-door-light{position:absolute;inset:0;background:radial-gradient(circle at 50% 58%,#fff 0,#ffd9a0 30%,#f59a2c 70%,#a4501a 100%);transform:scale(.6);opacity:0;animation:mp-glow 1s ease .5s forwards}
.mp-leaf{position:absolute;top:0;bottom:0;width:50.5%;background:linear-gradient(180deg,#2a2f38,#14181f);transition:none;animation:mp-open 1s cubic-bezier(.6,0,.2,1) .45s forwards}
.mp-leaf.l{left:0;transform-origin:left center}.mp-leaf.r{right:0;transform-origin:right center;animation-name:mp-open-r}
.mp-intro-logo{opacity:0;animation:mp-fade .7s ease .9s forwards,mp-fadeout .4s ease 1.7s forwards}
.mp-intro-skip{position:absolute;right:1rem;bottom:1rem;border:1px solid var(--color-line-strong);background:var(--color-surface);border-radius:8px;padding:.6rem 1rem;font-size:.9rem;color:var(--color-ink)}
.mp-intro-skip:hover{border-color:var(--color-ink)}
@keyframes mp-open{to{transform:perspective(500px) rotateY(-78deg)}}
@keyframes mp-open-r{to{transform:perspective(500px) rotateY(78deg)}}
@keyframes mp-glow{to{opacity:1;transform:scale(1.15)}}
@keyframes mp-fade{to{opacity:1}}@keyframes mp-fadeout{to{opacity:0}}
@keyframes mp-zoom{to{transform:scale(9)}}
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
        setTimeout(function () { el.remove(); }, 800);
    }
    document.getElementById('mp-intro-skip').addEventListener('click', close);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    setTimeout(close, 2500);
})();
</script>
