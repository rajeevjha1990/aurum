{{-- Cookie consent banner · simple, non-intrusive --}}
<div id="cookieBanner" style="position:fixed;bottom:20px;left:20px;right:20px;max-width:520px;margin:0 auto;background:#16161a;border:1px solid rgba(212,169,91,0.25);border-radius:12px;padding:16px 20px;z-index:1000;display:none;box-shadow:0 20px 60px rgba(0,0,0,0.4);">
    <div style="display:flex;gap:12px;align-items:flex-start;">
        <div style="flex:1;font-size:13px;color:#B8B8C0;line-height:1.5;">
            We use cookies for analytics and to improve your experience.
            <a href="/privacy" style="color:#D4A95B;text-decoration:underline;">Privacy policy</a>
        </div>
        <button onclick="acceptCookies()" style="background:#D4A95B;color:#0a0a0c;border:none;padding:8px 16px;border-radius:6px;font-size:12px;font-weight:700;cursor:pointer;font-family:inherit;white-space:nowrap;">
            Accept
        </button>
    </div>
</div>
<script>
    (function() {
        if (!localStorage.getItem('aurum_cookies_accepted')) {
            document.getElementById('cookieBanner').style.display = 'block';
        }
    })();
    
    function acceptCookies() {
        localStorage.setItem('aurum_cookies_accepted', '1');
        document.getElementById('cookieBanner').style.display = 'none';
    }
</script>
