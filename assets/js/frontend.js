(function($){
  function openLoginModal(){
    var modal = $('.wup-ref-register-modal');
    if(!modal.length){
      modal = $('<div class="wup-ref-register-modal"><div></div></div>').appendTo('body');
      modal.find('div').html('<div class="wup-login-required">برای تماشای این فیلم با لینک معرفی، ابتدا وارد شوید یا ثبت‌نام کنید.</div>');
    }
    modal.addClass('is-open');
  }
  $(document).on('click','.wup-auth-tab',function(){
    var mode=$(this).data('wup-auth');
    $('.wup-auth-tab').removeClass('is-active'); $(this).addClass('is-active');
    $('.wup-auth-form').removeClass('is-active'); $('[data-wup-auth-panel="'+mode+'"]').addClass('is-active');
  });
  $(document).on('click','.wup-fav-btn',function(e){
    e.preventDefault();
    var btn=$(this);
    if(!window.WUP || !WUP.isLoggedIn){ openLoginModal(); return; }
    $.post(WUP.ajax,{action:'wup_toggle_favorite',nonce:WUP.nonce,post_id:btn.data('post-id'),type:btn.data('type')},function(res){
      if(res && res.success){ btn.toggleClass('is-active',!!res.data.active); if(res.data.icon){ btn.find('.wup-icon').replaceWith(res.data.icon); } }
    });
  });
  $(document).on('click','.wup-copy-input',function(){this.select();document.execCommand('copy');});
  function markComplete(){
    if(!window.WUP || !WUP.isLoggedIn || !WUP.movieRef || !WUP.postId) return;
    $.post(WUP.ajax,{action:'wup_mark_complete',nonce:WUP.nonce,post_id:WUP.postId,code:WUP.movieRef});
  }
  document.addEventListener('ended',function(e){ if(e.target && e.target.tagName && e.target.tagName.toLowerCase()==='video') markComplete(); },true);
  document.addEventListener('wupVideoComplete',markComplete);
  window.WUPMarkWatched = markComplete;
})(jQuery);

(function($){
  var WUP_MAX_IMAGE_SIZE = 2.5 * 1024 * 1024;
  var WUP_MAX_IMAGE_SIZE_TEXT = 'حجم تصویر نباید بیشتر از ۲.۵ مگابایت باشد.';
  $(document).on('change','[data-wup-avatar-upload]',function(){
    var input=this;
    if(!input.files || !input.files[0] || !window.WUP){return;}
    var box=$(input).closest('.wup-profile-avatar-box');
    var progress=box.find('[data-wup-upload-progress]');
    var bar=progress.find('span');
    var status=box.find('[data-wup-upload-status]');

    if(input.files[0].size > WUP_MAX_IMAGE_SIZE){
      input.value='';
      progress.removeClass('is-active is-done');
      bar.css('width','0%');
      status.text(WUP_MAX_IMAGE_SIZE_TEXT);
      return;
    }

    var formData=new FormData();
    formData.append('action','wup_upload_avatar');
    formData.append('nonce',WUP.nonce || '');
    formData.append('avatar',input.files[0]);

    progress.removeClass('is-done').addClass('is-active');
    bar.css('width','0%');
    status.text('در حال آپلود...');

    var xhr=new XMLHttpRequest();
    xhr.open('POST', WUP.ajax, true);
    xhr.upload.onprogress=function(e){
      if(e.lengthComputable){
        var percent=Math.round((e.loaded/e.total)*100);
        bar.css('width',percent+'%');
        status.text(percent+'٪ آپلود شد');
      }
    };
    xhr.onload=function(){
      var res=null;
      try{res=JSON.parse(xhr.responseText);}catch(e){}
      if(xhr.status>=200 && xhr.status<300 && res && res.success && res.data && res.data.url){
        progress.addClass('is-done');
        bar.css('width','100%');
        status.text(res.data.message || 'آپلود کامل شد.');
        $('[data-wup-avatar-preview]').attr('src',res.data.url);
        $('.wup-user-mini img.avatar, .wup-user-avatar img').attr('src',res.data.url).attr('srcset','');
        $('.wup-user-avatar.is-initial').removeClass('is-initial').empty().append($('<img>', {src: res.data.url, alt: ''}));
        input.value='';
      }else{
        var msg=(res && res.data && res.data.message) ? res.data.message : 'آپلود ناموفق بود.';
        progress.removeClass('is-active is-done');
        status.text(msg);
      }
    };
    xhr.onerror=function(){
      progress.removeClass('is-active is-done');
      status.text('خطا در آپلود تصویر.');
    };
    xhr.send(formData);
  });
})(jQuery);

/* Watan User Panel 1.2.14 - panel background ajax upload/remove with 20MB limit and server compression */
(function($){
  var WUP_MAX_IMAGE_SIZE = 20 * 1024 * 1024;
  var WUP_MAX_IMAGE_SIZE_TEXT = 'حجم تصویر پس‌زمینه نباید بیشتر از ۲۰ مگابایت باشد.';
  function ensureStatus($box){
    var $status = $box.find('[data-wup-bg-upload-status]');
    if(!$status.length){
      $status = $('<small class="wup-upload-status" data-wup-bg-upload-status></small>').appendTo($box);
    }
    return $status;
  }

  function setProgress($box, percent, text, done){
    var $progress = $box.find('[data-wup-bg-upload-progress]');
    var $bar = $progress.find('span');
    var $status = ensureStatus($box);
    $progress.addClass('is-active').toggleClass('is-done', !!done);
    $bar.css('width', Math.max(0, Math.min(100, percent)) + '%');
    if(text){ $status.text(text); }
  }

  $(document).on('change','[data-wup-bg-upload]',function(){
    var input = this;
    if(!input.files || !input.files[0] || !window.WUP){ return; }

    var $box = $(input).closest('[data-wup-bg-box]');
    var $progress = $box.find('[data-wup-bg-upload-progress]');
    var $status = ensureStatus($box);
    if(input.files[0].size > WUP_MAX_IMAGE_SIZE){
      input.value = '';
      $progress.removeClass('is-active is-done');
      $progress.find('span').css('width','0%');
      $status.text(WUP_MAX_IMAGE_SIZE_TEXT);
      return;
    }

    var formData = new FormData();
    formData.append('action','wup_upload_panel_background');
    formData.append('nonce',WUP.nonce || '');
    formData.append('bg_image',input.files[0]);

    $progress.removeClass('is-done').addClass('is-active');
    $progress.find('span').css('width','0%');
    $status.text('در حال آپلود و فشرده‌سازی تصویر...');

    var xhr = new XMLHttpRequest();
    xhr.open('POST', WUP.ajax, true);
    xhr.upload.onprogress = function(e){
      if(e.lengthComputable){
        var percent = Math.round((e.loaded / e.total) * 100);
        setProgress($box, percent, percent + '٪ آپلود شد', false);
      }
    };
    xhr.onload = function(){
      var res = null;
      try { res = JSON.parse(xhr.responseText); } catch(e) {}
      if(xhr.status >= 200 && xhr.status < 300 && res && res.success && res.data && res.data.url){
        setProgress($box, 100, res.data.message || 'آپلود کامل شد.', true);
        var freshUrl = res.data.url + (res.data.url.indexOf('?') === -1 ? '?' : '&') + 'live=' + Date.now();
        var $preview = $box.find('[data-wup-bg-preview]');
        $preview.removeClass('is-empty').addClass('has-image').empty().append($('<img>', {src: freshUrl, alt: ''}));
        $('.wup-panel-bg-image').remove();
        $('.wup-panel').addClass('wup-has-custom-bg');
        $('<div class="wup-panel-bg-image" aria-hidden="true"></div>').css('background-image', 'url("' + freshUrl + '")').prependTo('.wup-panel');
        $box.find('[data-wup-remove-bg]').removeClass('is-hidden');
        input.value = '';
      } else {
        var msg = (res && res.data && res.data.message) ? res.data.message : 'آپلود تصویر ناموفق بود.';
        $progress.removeClass('is-active is-done');
        $status.text(msg);
      }
    };
    xhr.onerror = function(){
      $progress.removeClass('is-active is-done');
      $status.text('خطا در آپلود تصویر پس‌زمینه.');
    };
    xhr.send(formData);
  });

  $(document).on('click','[data-wup-remove-bg]',function(e){
    e.preventDefault();
    if(!window.WUP){ return; }
    var $btn = $(this);
    var $box = $btn.closest('[data-wup-bg-box]');
    var $status = ensureStatus($box);

    $btn.prop('disabled', true).addClass('is-loading');
    $status.text('در حال حذف تصویر...');

    $.post(WUP.ajax, {action:'wup_remove_panel_background', nonce:WUP.nonce || ''}, function(res){
      if(res && res.success){
        $box.find('[data-wup-bg-preview]').removeClass('has-image').addClass('is-empty').html('<span>هنوز تصویری انتخاب نشده است</span>');
        $('.wup-panel-bg-image').remove();
        $('.wup-panel').removeClass('wup-has-custom-bg');
        $btn.addClass('is-hidden');
        $box.find('[data-wup-bg-upload-progress]').removeClass('is-active is-done').find('span').css('width','0%');
        $status.text((res.data && res.data.message) ? res.data.message : 'تصویر پس‌زمینه حذف شد.');
      } else {
        $status.text('حذف تصویر ناموفق بود.');
      }
    }).fail(function(){
      $status.text('خطا در حذف تصویر پس‌زمینه.');
    }).always(function(){
      $btn.prop('disabled', false).removeClass('is-loading');
    });
  });
})(jQuery);

/* Watan User Panel 1.2.2 - mobile drawer menu fixed to viewport */
(function($){
  function openDrawer(){
    $('body').addClass('wup-mobile-panel-open');
    $('.wup-mobile-menu-toggle').attr('aria-expanded','true');
  }
  function closeDrawer(){
    if (!$('body').hasClass('wup-mobile-panel-open')) return;
    $('body').removeClass('wup-mobile-panel-open');
    $('.wup-mobile-menu-toggle').attr('aria-expanded','false');
  }
  $(document).on('click','.wup-mobile-menu-toggle',function(e){
    e.preventDefault();
    if ($('body').hasClass('wup-mobile-panel-open')) { closeDrawer(); } else { openDrawer(); }
  });
  $(document).on('click','.wup-mobile-menu-backdrop,.wup-nav a',function(){ closeDrawer(); });
  $(document).on('keyup',function(e){ if(e.key === 'Escape'){ closeDrawer(); } });
})(jQuery);

/* Watan User Panel 1.0.10 - keep mobile drawer button hidden while drawer is open */
(function($){
  $(document).on('click','.wup-mobile-menu-toggle',function(){
    if($('body').hasClass('wup-mobile-panel-open')){
      $(this).attr('aria-expanded','true');
    }else{
      $(this).attr('aria-expanded','false');
    }
  });
  $(document).on('click','.wup-mobile-menu-backdrop,.wup-nav a',function(){
    $('.wup-mobile-menu-toggle').attr('aria-expanded','false');
  });
})(jQuery);

/* Watan User Panel 1.0.13 - 15min watch/download income tracking + fading notices */
(function($){
  function wupCanTrack(){ return window.WUP && WUP.isLoggedIn && WUP.movieRef && WUP.postId; }
  function wupReward(source){
    if(!wupCanTrack()) return;
    $.post(WUP.ajax, {
      action: 'wup_mark_complete',
      nonce: WUP.nonce,
      post_id: WUP.postId,
      code: WUP.movieRef,
      source: source || 'watch_15min'
    });
  }
  function wupDownloadReward(){
    if(!wupCanTrack()) return;
    $.post(WUP.ajax, {
      action: 'wup_track_download',
      nonce: WUP.nonce,
      post_id: WUP.postId,
      code: WUP.movieRef,
      source: 'download'
    });
  }

  var rewarded15 = false;
  var watchedSeconds = 0;
  var lastTick = 0;

  function bindVideoWatch(){
    var videos = document.querySelectorAll('video');
    videos.forEach(function(video){
      if(video.dataset.wupWatchBound === '1') return;
      video.dataset.wupWatchBound = '1';
      video.addEventListener('play', function(){ lastTick = Date.now(); }, true);
      video.addEventListener('timeupdate', function(){
        if(rewarded15 || !wupCanTrack()) return;
        if(video.paused || video.ended) return;
        var now = Date.now();
        if(!lastTick) lastTick = now;
        var diff = Math.max(0, Math.min(8, (now - lastTick) / 1000));
        lastTick = now;
        watchedSeconds += diff;
        if(watchedSeconds >= 900){
          rewarded15 = true;
          wupReward('watch_15min');
        }
      }, true);
    });
  }

  setInterval(bindVideoWatch, 2500);
  bindVideoWatch();

  document.addEventListener('click', function(e){
    var a = e.target.closest ? e.target.closest('a[href]') : null;
    if(!a || !wupCanTrack()) return;
    var href = (a.getAttribute('href') || '').toLowerCase();
    var cls = (a.className || '').toString().toLowerCase();
    var looksDownload = a.hasAttribute('download') || /download|dl-|dl_|part-download|file|mkv|mp4|avi|zip|rar/.test(href + ' ' + cls);
    if(looksDownload){
      wupDownloadReward();
    }
  }, true);

  window.WUPRewardWatch15 = function(){ wupReward('watch_15min'); };
  window.WUPRewardDownload = wupDownloadReward;

  function fadeNotices(){
    $('.wup-notice,.wup-auth-notice,.wup-alert,.wup-panel-notice').each(function(){
      var el=$(this);
      if(el.data('wupFadeBound')) return;
      el.data('wupFadeBound',1);
      setTimeout(function(){
        el.addClass('is-fading');
        setTimeout(function(){ el.slideUp(220,function(){ el.remove(); }); }, 420);
      },8000);
    });
  }
  $(fadeNotices);
  setInterval(fadeNotices,1500);
})(jQuery);

/* Watan User Panel 1.1.9 - animate liquid meter fill-in on load */
(function($){
  function fillMeters(){
    $('.wup-liquid-meter[data-fill]').each(function(){
      var $m = $(this);
      var target = parseFloat($m.attr('data-fill')) || 0;
      if(target < 90){
        $m.addClass('wup-liquid-wave');
      }else{
        $m.removeClass('wup-liquid-wave');
      }
      requestAnimationFrame(function(){
        requestAnimationFrame(function(){
          $m.css('--wup-fill', target + '%');
        });
      });
    });
  }
  $(document).ready(function(){ setTimeout(fillMeters, 150); });
})(jQuery);

/* Watan User Panel 1.2.1 - live movie/series search, results appended to body */
(function($){
  var timer = null;

  function getResults($wrap){
    var id = $wrap.attr('data-wup-search-id');
    if(!id){
      id = 'wup-search-' + Math.random().toString(36).slice(2);
      $wrap.attr('data-wup-search-id', id);
    }
    var $results = $('body > .wup-movie-search-results[data-wup-search-id="'+id+'"]');
    if(!$results.length){
      $results = $('<div class="wup-movie-search-results" data-wup-search-id="'+id+'"></div>').appendTo('body');
    }
    $results.data('wupWrap', $wrap);
    return $results;
  }

  function closeResults($wrap){
    if(!$wrap || !$wrap.length){
      $('body > .wup-movie-search-results').empty().removeClass('is-open').css({top:'',left:'',width:''});
      return;
    }
    getResults($wrap).empty().removeClass('is-open').css({top:'', left:'', width:''});
  }

  function positionResults($wrap){
    var $input = $wrap.find('.wup-movie-search-input');
    if(!$input.length || !$input[0]) return;
    var $results = getResults($wrap);
    var rect = $input[0].getBoundingClientRect();
    var margin = 10;
    var width = Math.max(220, rect.width);
    var left = rect.left;
    if(left + width > window.innerWidth - margin){ left = Math.max(margin, window.innerWidth - width - margin); }
    if(window.innerWidth <= 767){
      left = 14;
      width = window.innerWidth - 28;
    }
    $results.css({
      position: 'fixed',
      top: Math.min(rect.bottom + 6, window.innerHeight - 90) + 'px',
      left: left + 'px',
      width: width + 'px'
    });
  }

  $(document).on('input', '.wup-movie-search-input', function(){
    var $input = $(this);
    var $wrap = $input.closest('.wup-movie-search-wrap');
    var $results = getResults($wrap);
    $wrap.find('.wup-movie-search-id').val('');
    var term = $input.val().trim();
    clearTimeout(timer);
    if (term.length < 2) { closeResults($wrap); return; }
    timer = setTimeout(function(){
      if (!window.WUP || !WUP.ajax) return;
      $.get(WUP.ajax, {action: 'wup_search_movies', nonce: WUP.nonce, term: term}, function(res){
        if (!res || !res.success) return;
        var items = (res.data && res.data.items) ? res.data.items : [];
        $results = getResults($wrap).empty();
        if (!items.length) {
          $results.append($('<div class="wup-movie-search-empty"></div>').text('نتیجه‌ای پیدا نشد.'));
        } else {
          items.forEach(function(item){
            $('<div class="wup-movie-search-item"></div>')
              .attr('data-id', item.id)
              .attr('data-title', item.title)
              .append($('<span class="wup-movie-search-title"></span>').text(item.title))
              .append($('<span class="wup-movie-search-type"></span>').text(item.type))
              .appendTo($results);
          });
        }
        positionResults($wrap);
        $results.addClass('is-open');
      });
    }, 350);
  });

  $(window).on('resize scroll', function(){
    $('body > .wup-movie-search-results.is-open').each(function(){
      var $wrap = $(this).data('wupWrap');
      if($wrap && $wrap.length){ positionResults($wrap); }
    });
  });

  $(document).on('click', '.wup-movie-search-item', function(){
    var $item = $(this);
    var $results = $item.closest('.wup-movie-search-results');
    var $wrap = $results.data('wupWrap');
    if(!$wrap || !$wrap.length){ return; }
    $wrap.find('.wup-movie-search-id').val($item.attr('data-id'));
    $wrap.find('.wup-movie-search-input').val($item.attr('data-title'));
    closeResults($wrap);
  });

  $(document).on('click', function(e){
    if($(e.target).closest('.wup-movie-search-wrap, body > .wup-movie-search-results').length) return;
    closeResults($());
  });
})(jQuery);

/* Watan User Panel 1.2.4 - reliable mobile drawer navigation */
(function(){
  document.addEventListener('click', function(e){
    var link = e.target && e.target.closest ? e.target.closest('.wup-sidebar .wup-nav a') : null;
    if(!link) return;
    var href = link.getAttribute('href');
    if(!href || href === '#') return;
    e.preventDefault();
    e.stopPropagation();
    if(e.stopImmediatePropagation){ e.stopImmediatePropagation(); }
    document.body.classList.remove('wup-mobile-panel-open');
    window.location.href = href;
  }, true);
})();


/* Watan User Panel 1.2.5 - portal mobile drawer to body so sticky headers cannot cover it */
(function(){
  var state = null;
  var mq = window.matchMedia ? window.matchMedia('(max-width: 767px)') : null;

  function isMobile(){
    return mq ? mq.matches : (window.innerWidth <= 767);
  }

  function copyPanelVars(panel){
    if(!panel || !state) return;
    var styles = window.getComputedStyle(panel);
    var vars = ['--wup-bg','--wup-accent','--wup-text','--wup-panel-font','--wup-purple','--wup-purple-2'];
    [state.sidebar,state.backdrop,state.toggle].forEach(function(el){
      if(!el) return;
      vars.forEach(function(name){
        var value = styles.getPropertyValue(name);
        if(value){ el.style.setProperty(name,value.trim()); }
      });
      var font = styles.getPropertyValue('--wup-panel-font');
      if(font){ el.style.fontFamily = font.trim(); }
    });
  }

  function initState(){
    if(state) return state;
    var panel = document.querySelector('.wup-panel');
    if(!panel) return null;
    var sidebar = panel.querySelector('.wup-sidebar');
    var backdrop = panel.querySelector('.wup-mobile-menu-backdrop');
    var toggle = panel.querySelector('.wup-mobile-menu-toggle');
    if(!sidebar || !backdrop || !toggle) return null;

    state = {
      panel: panel,
      sidebar: sidebar,
      backdrop: backdrop,
      toggle: toggle,
      portaled: false,
      sidebarMark: document.createComment('wup-sidebar-original-position'),
      backdropMark: document.createComment('wup-backdrop-original-position'),
      toggleMark: document.createComment('wup-toggle-original-position')
    };

    sidebar.parentNode.insertBefore(state.sidebarMark, sidebar);
    backdrop.parentNode.insertBefore(state.backdropMark, backdrop);
    toggle.parentNode.insertBefore(state.toggleMark, toggle);
    copyPanelVars(panel);
    return state;
  }

  function moveToBody(){
    var s = initState();
    if(!s || s.portaled) return;
    copyPanelVars(s.panel);
    s.sidebar.classList.add('wup-is-portaled');
    s.backdrop.classList.add('wup-is-portaled');
    s.toggle.classList.add('wup-is-portaled');
    document.body.appendChild(s.backdrop);
    document.body.appendChild(s.sidebar);
    document.body.appendChild(s.toggle);
    document.body.classList.add('wup-mobile-drawer-portaled');
    s.portaled = true;
  }

  function moveBack(){
    var s = state;
    if(!s || !s.portaled) return;
    document.body.classList.remove('wup-mobile-panel-open','wup-mobile-drawer-portaled');
    s.toggle.classList.remove('wup-is-portaled');
    s.backdrop.classList.remove('wup-is-portaled');
    s.sidebar.classList.remove('wup-is-portaled');
    if(s.toggleMark.parentNode){ s.toggleMark.parentNode.insertBefore(s.toggle, s.toggleMark.nextSibling); }
    if(s.backdropMark.parentNode){ s.backdropMark.parentNode.insertBefore(s.backdrop, s.backdropMark.nextSibling); }
    if(s.sidebarMark.parentNode){ s.sidebarMark.parentNode.insertBefore(s.sidebar, s.sidebarMark.nextSibling); }
    s.portaled = false;
  }

  function syncDrawerPortal(){
    if(isMobile()){
      moveToBody();
    }else{
      moveBack();
    }
  }

  if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', syncDrawerPortal);
  }else{
    syncDrawerPortal();
  }

  window.addEventListener('resize', syncDrawerPortal, {passive:true});
  window.addEventListener('orientationchange', function(){ setTimeout(syncDrawerPortal, 80); }, {passive:true});
  document.addEventListener('click', function(e){
    if(e.target && e.target.closest && e.target.closest('.wup-mobile-menu-toggle')){
      syncDrawerPortal();
    }
  }, true);
})();


/* Watan User Panel 1.2.8 - dashboard announcement modal outside panel */
(function($){
  function getAnnouncementModal(){
    var $modal = $('[data-wup-announcement-modal]').first();
    if($modal.length && !$modal.parent().is('body')){
      $modal.appendTo(document.body);
    }
    return $modal;
  }
  function closeAnnouncementModal(){
    $('[data-wup-announcement-modal]').attr('hidden', true).removeClass('is-open');
    $('body').removeClass('wup-announcement-modal-open');
  }
  $(document).on('click','.wup-announcement-item',function(){
    var $modal = getAnnouncementModal();
    if(!$modal.length) return;
    $modal.find('.wup-announcement-modal-title').text($(this).data('title') || '');
    $modal.find('.wup-announcement-modal-date').text($(this).data('date') || '');
    $modal.find('.wup-announcement-modal-body').text($(this).data('message') || '');
    $modal.attr('hidden', false).addClass('is-open');
    $('body').addClass('wup-announcement-modal-open');
  });
  $(document).on('click','[data-wup-announcement-close]',function(){ closeAnnouncementModal(); });
  $(document).on('keyup',function(e){ if(e.key === 'Escape'){ closeAnnouncementModal(); } });
  $(function(){ getAnnouncementModal(); });
})(jQuery);


/* Watan User Panel - live personalization without page/cache refresh */
(function($){
  var fontMap = {
    'default':'inherit',
    'system':'-apple-system, BlinkMacSystemFont, "Segoe UI", Tahoma, Arial, sans-serif',
    'tahoma':'Tahoma, Arial, sans-serif',
    'segoe':'"Segoe UI", Tahoma, Arial, sans-serif',
    'serif':'Georgia, "Times New Roman", serif'
  };
  function panelSelector(){ return '.wup-panel'; }
  function applyPersonalization(data){
    if(!data) return;
    var $panel = $(panelSelector()).first();
    if(!$panel.length) return;
    if(data.text){
      $panel.css('--wup-text', data.text);
      $panel.css('color', data.text);
    }
    var family = data.fontFamily || fontMap[data.font || 'default'] || 'inherit';
    $panel.css('--wup-panel-font', family);
    $panel.css('font-family', family);
    var panelId = $panel.attr('id') || '';
    if(panelId){
      var css = '#' + panelId + ',#' + panelId + ' *,#' + panelId + ' input,#' + panelId + ' textarea,#' + panelId + ' select,#' + panelId + ' button{font-family:' + family + ' !important;}';
      var $existingStyles = $('style[id^="wup-panel-user-font-"]');
      if($existingStyles.length){
        $existingStyles.text(css);
      }else{
        $('<style id="wup-panel-user-font-live-'+ panelId +'"></style>').text(css).appendTo('head');
      }
    }
    if(data.bgUrl){
      var bgUrl = data.bgUrl + (data.bgUrl.indexOf('?') === -1 ? '?' : '&') + 'live=' + Date.now();
      $panel.addClass('wup-has-custom-bg');
      var $bg = $panel.children('.wup-panel-bg-image').first();
      if(!$bg.length){ $bg = $('<div class="wup-panel-bg-image" aria-hidden="true"></div>').prependTo($panel); }
      $bg.css('background-image','url("' + bgUrl + '")');
    }
    if(data.icons){
      $('[data-wup-icon-name]').each(function(){
        var $old = $(this);
        var iconName = $old.attr('data-wup-icon-name');
        if(iconName && data.icons[iconName]){
          $old.replaceWith(data.icons[iconName]);
        }
      });
    }
    if(data.iconStyle){
      $('[data-wup-icon-style-select]').val(data.iconStyle);
      $('[data-wup-icon-style-option]').removeClass('is-active');
      $('[data-wup-icon-style-option="' + data.iconStyle + '"]').addClass('is-active');
    }
  }
  function currentFormData($form){
    var font = $form.find('select[name="font"]').val() || 'default';
    var iconStyle = $form.find('[name="icon_style"]').val() || 'default';
    return {
      text: $form.find('input[name="text"]').val() || '#ffffff',
      font: font,
      fontFamily: fontMap[font] || 'inherit',
      icon_style: iconStyle,
      iconStyle: iconStyle
    };
  }
  $(document).on('change input','form:has(input[name="action"][value="wup_save_personalization"]) input[name="text"], form:has(input[name="action"][value="wup_save_personalization"]) select[name="font"], form:has(input[name="action"][value="wup_save_personalization"]) [name="icon_style"]',function(){
    applyPersonalization(currentFormData($(this).closest('form')));
  });
  $(document).on('submit','form:has(input[name="action"][value="wup_save_personalization"])',function(e){
    if(!window.WUP || !WUP.ajax){ return; }
    e.preventDefault();
    var $form = $(this);
    var data = currentFormData($form);
    data.action = 'wup_save_personalization_ajax';
    data.nonce = WUP.nonce || '';
    applyPersonalization(data);
    var $btn = $form.find('button[type="submit"]');
    var oldText = $btn.text();
    $btn.prop('disabled', true).text('در حال ذخیره...');
    $.post(WUP.ajax, data, function(res){
      if(res && res.success && res.data){
        applyPersonalization(res.data);
        $btn.text(res.data.message || 'ذخیره شد');
      }else{
        $btn.text('خطا در ذخیره');
      }
      setTimeout(function(){ $btn.prop('disabled', false).text(oldText); }, 1200);
    }).fail(function(){
      $btn.text('خطا در ذخیره');
      setTimeout(function(){ $btn.prop('disabled', false).text(oldText); }, 1200);
    });
  });
  $(function(){
    if(window.WUP && WUP.ajax && WUP.isLoggedIn){
      $.post(WUP.ajax, {action:'wup_get_personalization', nonce:WUP.nonce || ''}, function(res){
        if(res && res.success && res.data){ applyPersonalization(res.data); }
      });
    }
  });
})(jQuery);


/* Watan User Panel 1.2.9 - keep announcement modal outside clipped containers */
(function($){
  function normalizeAnnouncementModals(){
    var $modals = $('[data-wup-announcement-modal]');
    if(!$modals.length) return $();
    $modals.each(function(){
      var $m = $(this);
      if(!$m.parent().is('body')){ $m.appendTo(document.body); }
    });
    return $('body > [data-wup-announcement-modal]').first();
  }
  $(function(){ normalizeAnnouncementModals(); });
  $(document).on('mousedown touchstart click','.wup-announcement-item',function(){
    normalizeAnnouncementModals();
  });
})(jQuery);


/* Watan User Panel 1.2.11 - prevent announcement click from opening mobile drawer */
(function(){
  function qs(sel, root){ return (root || document).querySelector(sel); }
  function qsa(sel, root){ return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function normalizeModal(){
    var modal = qs('[data-wup-announcement-modal]');
    if(modal && modal.parentNode !== document.body){ document.body.appendChild(modal); }
    return modal;
  }
  function closeMobileDrawer(){
    document.body.classList.remove('wup-mobile-panel-open');
    qsa('.wup-mobile-menu-toggle').forEach(function(btn){ btn.setAttribute('aria-expanded','false'); });
  }
  function openAnnouncement(item){
    var modal = normalizeModal();
    if(!modal || !item) return;
    closeMobileDrawer();
    var title = modal.querySelector('.wup-announcement-modal-title');
    var date = modal.querySelector('.wup-announcement-modal-date');
    var body = modal.querySelector('.wup-announcement-modal-body');
    if(title){ title.textContent = item.getAttribute('data-title') || ''; }
    if(date){ date.textContent = item.getAttribute('data-date') || ''; }
    if(body){ body.textContent = item.getAttribute('data-message') || ''; }
    modal.hidden = false;
    modal.classList.add('is-open');
    document.body.classList.add('wup-announcement-modal-open');
  }
  function blockAndOpen(e){
    var item = e.target && e.target.closest ? e.target.closest('.wup-announcement-item') : null;
    if(!item) return;
    e.preventDefault();
    e.stopPropagation();
    if(e.stopImmediatePropagation){ e.stopImmediatePropagation(); }
    if(e.type === 'click' || e.type === 'touchend' || e.type === 'pointerup'){
      openAnnouncement(item);
    }
  }
  ['pointerdown','mousedown','touchstart'].forEach(function(type){
    document.addEventListener(type, function(e){
      var item = e.target && e.target.closest ? e.target.closest('.wup-announcement-item') : null;
      if(!item) return;
      e.stopPropagation();
      if(e.stopImmediatePropagation){ e.stopImmediatePropagation(); }
    }, true);
  });
  ['click','touchend','pointerup'].forEach(function(type){
    document.addEventListener(type, blockAndOpen, true);
  });
  document.addEventListener('click', function(e){
    if(!document.body.classList.contains('wup-announcement-modal-open')) return;
    if(e.target && e.target.closest && e.target.closest('.wup-mobile-menu-toggle,.wup-mobile-menu-backdrop')){
      e.preventDefault();
      e.stopPropagation();
      if(e.stopImmediatePropagation){ e.stopImmediatePropagation(); }
    }
  }, true);
})();

/* Watan User Panel 1.2.12 - hard-block mobile drawer while opening announcements */
(function(){
  var blockUntil = 0;
  function now(){ return Date.now ? Date.now() : (new Date()).getTime(); }
  function armBlock(){ blockUntil = now() + 1400; document.body.classList.add('wup-announcement-interaction'); }
  function disarmLater(){ setTimeout(function(){ if(now() > blockUntil){ document.body.classList.remove('wup-announcement-interaction'); } }, 1500); }
  function isBlocked(){ return document.body.classList.contains('wup-announcement-modal-open') || now() < blockUntil; }
  function closeDrawer(){
    document.body.classList.remove('wup-mobile-panel-open');
    Array.prototype.forEach.call(document.querySelectorAll('.wup-mobile-menu-toggle'), function(btn){ btn.setAttribute('aria-expanded','false'); });
  }
  function itemFromEvent(e){ return e.target && e.target.closest ? e.target.closest('.wup-announcement-item') : null; }
  ['pointerdown','touchstart','mousedown','click','touchend','pointerup'].forEach(function(type){
    document.addEventListener(type, function(e){
      var item = itemFromEvent(e);
      if(!item) return;
      armBlock();
      closeDrawer();
      if(type !== 'click' && type !== 'touchend' && type !== 'pointerup'){
        e.stopPropagation();
        if(e.stopImmediatePropagation){ e.stopImmediatePropagation(); }
      }
      disarmLater();
    }, true);
  });
  ['pointerdown','touchstart','mousedown','click','touchend','pointerup'].forEach(function(type){
    document.addEventListener(type, function(e){
      if(!isBlocked()) return;
      if(e.target && e.target.closest && e.target.closest('.wup-mobile-menu-toggle,.wup-mobile-menu-backdrop')){
        e.preventDefault();
        e.stopPropagation();
        if(e.stopImmediatePropagation){ e.stopImmediatePropagation(); }
        closeDrawer();
      }
    }, true);
  });
  document.addEventListener('click', function(){ if(isBlocked()){ closeDrawer(); } }, true);
})();


/* Watan User Panel 1.2.16 - authoritative mobile announcement modal handler */
(function(){
  var lockUntil = 0;
  var lastItem = null;
  var lastOpenAt = 0;
  function now(){ return Date.now ? Date.now() : (new Date()).getTime(); }
  function qsa(sel){ return Array.prototype.slice.call(document.querySelectorAll(sel)); }
  function lockDrawer(ms){
    lockUntil = now() + (ms || 1800);
    document.body.classList.add('wup-announcement-interaction');
    setTimeout(function(){
      if(now() >= lockUntil && !document.body.classList.contains('wup-announcement-modal-open')){
        document.body.classList.remove('wup-announcement-interaction');
      }
    }, (ms || 1800) + 80);
  }
  function closeDrawerHard(){
    document.body.classList.remove('wup-mobile-panel-open');
    qsa('.wup-mobile-menu-toggle').forEach(function(btn){ btn.setAttribute('aria-expanded','false'); });
  }
  function normalizeModal(){
    var modals = qsa('[data-wup-announcement-modal]');
    if(!modals.length) return null;
    var modal = modals[0];
    if(modal.parentNode !== document.body){ document.body.appendChild(modal); }
    for(var i=1;i<modals.length;i++){
      if(modals[i] !== modal){ modals[i].setAttribute('hidden','hidden'); }
    }
    return modal;
  }
  function fillAndOpen(item){
    if(!item) return;
    var t = now();
    if(lastItem === item && (t - lastOpenAt) < 450){ return; }
    lastItem = item;
    lastOpenAt = t;
    lockDrawer(2400);
    closeDrawerHard();
    var modal = normalizeModal();
    if(!modal) return;
    var title = modal.querySelector('.wup-announcement-modal-title');
    var date = modal.querySelector('.wup-announcement-modal-date');
    var body = modal.querySelector('.wup-announcement-modal-body');
    if(title){ title.textContent = item.getAttribute('data-title') || ''; }
    if(date){ date.textContent = item.getAttribute('data-date') || ''; }
    if(body){ body.textContent = item.getAttribute('data-message') || ''; }
    modal.removeAttribute('hidden');
    modal.hidden = false;
    modal.classList.add('is-open');
    document.body.classList.add('wup-announcement-modal-open');
    closeDrawerHard();
  }
  function stopAll(e){
    e.preventDefault();
    e.stopPropagation();
    if(e.stopImmediatePropagation){ e.stopImmediatePropagation(); }
  }
  function announcementItemFromEvent(e){
    return e.target && e.target.closest ? e.target.closest('.wup-announcement-item') : null;
  }
  ['pointerdown','touchstart','mousedown','click','touchend','pointerup'].forEach(function(type){
    document.addEventListener(type, function(e){
      var item = announcementItemFromEvent(e);
      if(!item) return;
      stopAll(e);
      fillAndOpen(item);
    }, true);
  });
  ['pointerdown','touchstart','mousedown','click','touchend','pointerup'].forEach(function(type){
    document.addEventListener(type, function(e){
      var blocked = document.body.classList.contains('wup-announcement-modal-open') || now() < lockUntil;
      if(!blocked) return;
      if(e.target && e.target.closest && e.target.closest('.wup-mobile-menu-toggle,.wup-mobile-menu-backdrop')){
        stopAll(e);
        closeDrawerHard();
      }
    }, true);
  });
  document.addEventListener('click', function(e){
    if(e.target && e.target.closest && e.target.closest('[data-wup-announcement-close]')){
      closeDrawerHard();
      document.body.classList.remove('wup-announcement-modal-open','wup-announcement-interaction');
    }
  }, true);
  document.addEventListener('keyup', function(e){
    if(e.key === 'Escape'){
      closeDrawerHard();
      document.body.classList.remove('wup-announcement-modal-open','wup-announcement-interaction');
    }
  }, true);
})();


/* Watan User Panel 1.2.18 - Chrome auth runtime class + stable notice behavior */
(function(){
  function applyAuthRuntimeClass(){
    if(document.querySelector('.wup-auth-pro.wup-auth-wrap, .wup-login-required .wup-auth-pro')){
      document.body.classList.add('wup-auth-runtime');
      document.documentElement.classList.add('wup-auth-html-runtime');
    }
    if(/Chrome\//.test(navigator.userAgent || '') && !/Edg\//.test(navigator.userAgent || '')){
      document.body.classList.add('wup-is-chrome');
    }
  }
  if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', applyAuthRuntimeClass);
  }else{
    applyAuthRuntimeClass();
  }
  window.addEventListener('pageshow', applyAuthRuntimeClass);
})();


/* Watan User Panel 1.2.20 - mobile-only dashboard announcement placement */
(function(){
  var mq = window.matchMedia ? window.matchMedia('(max-width: 767px)') : null;
  var placeholder = null;

  function isMobile(){
    return mq ? mq.matches : (window.innerWidth <= 767);
  }

  function ensurePlaceholder(card){
    if(placeholder && placeholder.parentNode) return placeholder;
    placeholder = document.createComment('wup-dashboard-announcements-original-position');
    if(card && card.parentNode){
      card.parentNode.insertBefore(placeholder, card);
    }
    return placeholder;
  }

  function moveDashboardAnnouncements(){
    var card = document.querySelector('.wup-dashboard-announcements-card');
    if(!card) return;

    ensurePlaceholder(card);

    var dashGrid = document.querySelector('.wup-dash-grid');
    var firstRequestCard = dashGrid ? dashGrid.querySelector('.wup-dash-mini') : null;

    if(isMobile()){
      if(dashGrid){
        card.classList.add('wup-announcements-mobile-placed');
        if(firstRequestCard){
          dashGrid.insertBefore(card, firstRequestCard);
        }else{
          dashGrid.insertBefore(card, dashGrid.firstChild);
        }
      }
    }else{
      card.classList.remove('wup-announcements-mobile-placed');
      if(placeholder && placeholder.parentNode){
        placeholder.parentNode.insertBefore(card, placeholder.nextSibling);
      }
    }
  }

  document.addEventListener('DOMContentLoaded', moveDashboardAnnouncements);
  window.addEventListener('load', moveDashboardAnnouncements);
  window.addEventListener('resize', function(){ window.clearTimeout(window.wupAnnouncePlaceTimer); window.wupAnnouncePlaceTimer = window.setTimeout(moveDashboardAnnouncements, 120); });
  if(mq && mq.addEventListener){ mq.addEventListener('change', moveDashboardAnnouncements); }
  else if(mq && mq.addListener){ mq.addListener(moveDashboardAnnouncements); }
})();


/* Watan User Panel 1.2.22 - reliable mobile announcement click without accidental popup on scroll */
(function(){
  function qs(sel, ctx){ return (ctx || document).querySelector(sel); }
  function showAnnouncementModal(item){
    var modal = qs('[data-wup-announcement-modal]');
    if(!modal) return;
    if(modal.parentNode !== document.body){ document.body.appendChild(modal); }
    var title = item.getAttribute('data-title') || '';
    var date = item.getAttribute('data-date') || '';
    var message = item.getAttribute('data-message') || '';
    var titleNode = modal.querySelector('.wup-announcement-modal-title');
    var dateNode = modal.querySelector('.wup-announcement-modal-date');
    var bodyNode = modal.querySelector('.wup-announcement-modal-body');
    if(titleNode) titleNode.textContent = title;
    if(dateNode) dateNode.textContent = date;
    if(bodyNode) bodyNode.textContent = message;
    modal.hidden = false;
    modal.classList.add('is-open');
    document.body.classList.add('wup-announcement-modal-open');
  }
  function closeAnnouncementModalHard(){
    document.querySelectorAll('[data-wup-announcement-modal]').forEach(function(modal){
      modal.hidden = true;
      modal.classList.remove('is-open');
    });
    document.body.classList.remove('wup-announcement-modal-open');
  }
  document.addEventListener('touchstart', function(e){
    var item = e.target.closest && e.target.closest('.wup-announcement-item');
    if(!item) return;
    var t = e.touches && e.touches[0];
    if(!t) return;
    item.dataset.wupTouchStartX = String(t.clientX);
    item.dataset.wupTouchStartY = String(t.clientY);
    item.dataset.wupTouchMoved = '0';
  }, {passive:true, capture:true});
  document.addEventListener('touchmove', function(e){
    var item = e.target.closest && e.target.closest('.wup-announcement-item');
    if(!item) return;
    var t = e.touches && e.touches[0];
    if(!t) return;
    var sx = parseFloat(item.dataset.wupTouchStartX || t.clientX);
    var sy = parseFloat(item.dataset.wupTouchStartY || t.clientY);
    if(Math.abs(t.clientX - sx) > 10 || Math.abs(t.clientY - sy) > 10){
      item.dataset.wupTouchMoved = '1';
    }
  }, {passive:true, capture:true});
  document.addEventListener('click', function(e){
    var item = e.target.closest && e.target.closest('.wup-announcement-item');
    if(!item) return;
    var isMobile = window.matchMedia && window.matchMedia('(max-width: 767px)').matches;
    var moved = item.dataset.wupTouchMoved === '1';
    e.preventDefault();
    e.stopPropagation();
    if(typeof e.stopImmediatePropagation === 'function'){ e.stopImmediatePropagation(); }
    if(isMobile && moved){
      item.dataset.wupTouchMoved = '0';
      return;
    }
    showAnnouncementModal(item);
    item.dataset.wupTouchMoved = '0';
  }, true);
  document.addEventListener('click', function(e){
    var closeEl = e.target.closest && e.target.closest('[data-wup-announcement-close]');
    if(!closeEl) return;
    e.preventDefault();
    closeAnnouncementModalHard();
  }, true);
  document.addEventListener('keyup', function(e){
    if(e.key === 'Escape'){ closeAnnouncementModalHard(); }
  });
})();


/* Watan User Panel 1.2.27 - robust liquid waves + live mobile drawer color */
(function(){
  function rand(min,max){ return Math.random() * (max - min) + min; }
  function ensureWaveLayers(meter){
    if(!meter || meter.querySelector('.wup-liquid-wave-surface')) return;
    var back = document.createElement('i');
    back.className = 'wup-liquid-wave-surface is-back';
    back.setAttribute('aria-hidden','true');
    var front = document.createElement('i');
    front.className = 'wup-liquid-wave-surface is-front';
    front.setAttribute('aria-hidden','true');
    meter.insertBefore(back, meter.firstChild);
    meter.insertBefore(front, back.nextSibling);
  }
  function randomizeMeter(meter){
    if(!meter || !meter.classList.contains('wup-liquid-enhanced')) return;
    meter.style.setProperty('--wup-wave-speed-a', rand(7.8,11.8).toFixed(2) + 's');
    meter.style.setProperty('--wup-wave-speed-b', rand(10.5,15.5).toFixed(2) + 's');
    meter.style.setProperty('--wup-wave-drift-a', rand(16.5,24.0).toFixed(2) + 's');
    meter.style.setProperty('--wup-wave-drift-b', rand(20.0,30.0).toFixed(2) + 's');
    meter.style.setProperty('--wup-wave-bob-a', rand(1.6,3.8).toFixed(2) + '%');
    meter.style.setProperty('--wup-wave-bob-b', rand(1.1,3.0).toFixed(2) + '%');
    var front = meter.querySelector('.wup-liquid-wave-surface.is-front');
    var back = meter.querySelector('.wup-liquid-wave-surface.is-back');
    if(front){
      front.style.removeProperty('border-radius');
      front.style.removeProperty('opacity');
    }
    if(back){
      back.style.removeProperty('border-radius');
      back.style.removeProperty('opacity');
    }
  }
  function enhanceLiquidMeters(){
    document.querySelectorAll('.wup-liquid-meter[data-fill]').forEach(function(meter){
      ensureWaveLayers(meter);
      meter.classList.add('wup-liquid-enhanced');
      var target = parseFloat(meter.getAttribute('data-fill') || '0') || 0;
      target = Math.max(0, Math.min(100, target));
      var liquidLevel = target >= 90 ? Math.max(96, target) : target;
      meter.style.setProperty('--wup-liquid-level', liquidLevel + '%');
      if(target < 90){
        meter.classList.add('wup-liquid-wave');
        meter.classList.remove('wup-liquid-full');
      }else{
        meter.classList.add('wup-liquid-full');
        meter.classList.remove('wup-liquid-wave');
      }
      randomizeMeter(meter);
    });
  }
  function loopRandomWaves(){
    document.querySelectorAll('.wup-liquid-meter.wup-liquid-enhanced').forEach(randomizeMeter);
    setTimeout(loopRandomWaves, rand(9000,14000));
  }
  function syncDrawerTextColor(){
    var panel = document.querySelector('.wup-panel');
    if(!panel) return;
    var styles = window.getComputedStyle(panel);
    var text = styles.getPropertyValue('--wup-text') || panel.style.getPropertyValue('--wup-text') || '';
    var font = styles.getPropertyValue('--wup-panel-font') || panel.style.getPropertyValue('--wup-panel-font') || '';
    document.querySelectorAll('body > .wup-sidebar.wup-is-portaled, body > .wup-mobile-menu-toggle.wup-is-portaled, body > .wup-mobile-menu-backdrop.wup-is-portaled').forEach(function(el){
      if(text){
        el.style.setProperty('--wup-text', text.trim());
        if(el.classList.contains('wup-sidebar')){ el.style.color = text.trim(); }
      }
      if(font){
        el.style.setProperty('--wup-panel-font', font.trim());
        el.style.fontFamily = font.trim();
      }
    });
  }
  window.wupEnhanceLiquidMeters = enhanceLiquidMeters;
  window.wupSyncDrawerTextColor = syncDrawerTextColor;
  document.addEventListener('DOMContentLoaded', function(){
    setTimeout(enhanceLiquidMeters, 60);
    setTimeout(enhanceLiquidMeters, 700);
    setTimeout(syncDrawerTextColor, 120);
    loopRandomWaves();
  });
  window.addEventListener('resize', function(){ setTimeout(syncDrawerTextColor, 80); }, {passive:true});
  document.addEventListener('click', function(e){
    if(e.target && e.target.closest && e.target.closest('.wup-mobile-menu-toggle')){
      setTimeout(syncDrawerTextColor, 40);
    }
  }, true);
  ['input','change','submit'].forEach(function(type){
    document.addEventListener(type, function(e){
      var form = e.target && e.target.closest ? e.target.closest('form') : null;
      if(!form || !form.querySelector('input[name="action"][value="wup_save_personalization"]')) return;
      setTimeout(syncDrawerTextColor, 40);
      setTimeout(syncDrawerTextColor, 260);
    }, true);
  });
  setInterval(syncDrawerTextColor, 1800);
  var obs = new MutationObserver(function(){
    enhanceLiquidMeters();
    syncDrawerTextColor();
  });
  document.addEventListener('DOMContentLoaded', function(){
    obs.observe(document.body, {childList:true, subtree:true});
  });
})();


/* Watan User Panel 1.2.30 - keep liquid animated for all fills + fit large numbers */
(function(){
  function ensureLayers(meter){
    if(!meter) return;
    if(!meter.querySelector('.wup-liquid-wave-surface.is-back')){
      var back=document.createElement('i');
      back.className='wup-liquid-wave-surface is-back';
      back.setAttribute('aria-hidden','true');
      meter.insertBefore(back,meter.firstChild);
    }
    if(!meter.querySelector('.wup-liquid-wave-surface.is-front')){
      var front=document.createElement('i');
      front.className='wup-liquid-wave-surface is-front';
      front.setAttribute('aria-hidden','true');
      var backNode=meter.querySelector('.wup-liquid-wave-surface.is-back');
      meter.insertBefore(front,backNode ? backNode.nextSibling : meter.firstChild);
    }
  }
  function numberLengthFromMeter(meter){
    var span=meter.querySelector('span');
    if(!span) return 0;
    var text=(span.textContent || '').replace(/\s/g,'');
    var digits=text.replace(/[^0-9۰-۹٠-٩]/g,'');
    return Math.max(digits.length,text.length);
  }
  function tuneLiquidMeter(meter){
    if(!meter || !meter.matches('.wup-liquid-meter[data-fill]')) return;
    ensureLayers(meter);
    meter.classList.add('wup-liquid-enhanced','wup-liquid-wave');
    var target=parseFloat(meter.getAttribute('data-fill') || '0');
    if(!isFinite(target)) target=0;
    target=Math.max(0,Math.min(100,target));
    var level=target >= 90 ? 92 : target;
    meter.style.setProperty('--wup-liquid-level', level + '%');
    meter.style.setProperty('--wup-fill', target + '%');
    if(target >= 90){ meter.classList.add('wup-liquid-full'); }
    else{ meter.classList.remove('wup-liquid-full'); }
    var len=numberLengthFromMeter(meter);
    meter.classList.toggle('wup-liquid-number-long', len >= 4 && len < 7);
    meter.classList.toggle('wup-liquid-number-xlong', len >= 7);
  }
  function tuneAllLiquidMeters(){
    document.querySelectorAll('.wup-liquid-meter[data-fill]').forEach(tuneLiquidMeter);
  }
  window.wupTuneLiquidMeters = tuneAllLiquidMeters;
  document.addEventListener('DOMContentLoaded',function(){
    tuneAllLiquidMeters();
    setTimeout(tuneAllLiquidMeters,80);
    setTimeout(tuneAllLiquidMeters,450);
    setTimeout(tuneAllLiquidMeters,1200);
  });
  window.addEventListener('load',function(){ setTimeout(tuneAllLiquidMeters,60); },{passive:true});
  var obs=new MutationObserver(function(){ tuneAllLiquidMeters(); });
  document.addEventListener('DOMContentLoaded',function(){
    if(document.body){ obs.observe(document.body,{childList:true,subtree:true,characterData:true}); }
  });
})();


/* Watan User Panel 1.2.32 - one strong liquid splash on initial load only */
(function(){
  function ensureLiquidLayers(meter){
    if(!meter) return;
    if(!meter.querySelector('.wup-liquid-wave-surface.is-back')){
      var back=document.createElement('i');
      back.className='wup-liquid-wave-surface is-back';
      back.setAttribute('aria-hidden','true');
      meter.insertBefore(back,meter.firstChild);
    }
    if(!meter.querySelector('.wup-liquid-wave-surface.is-front')){
      var front=document.createElement('i');
      front.className='wup-liquid-wave-surface is-front';
      front.setAttribute('aria-hidden','true');
      var backNode=meter.querySelector('.wup-liquid-wave-surface.is-back');
      meter.insertBefore(front,backNode ? backNode.nextSibling : meter.firstChild);
    }
  }
  function triggerSplash(meter){
    if(!meter || meter.dataset.wupSplashDone === '1') return;
    ensureLiquidLayers(meter);
    meter.dataset.wupSplashDone='1';
    meter.classList.add('wup-liquid-enhanced','wup-liquid-intro-splash');
    window.setTimeout(function(){
      meter.classList.remove('wup-liquid-intro-splash');
    }, 2850);
  }
  function triggerAllSplashes(){
    document.querySelectorAll('.wup-liquid-meter[data-fill]').forEach(function(meter){
      window.setTimeout(function(){ triggerSplash(meter); }, 180);
    });
  }
  if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded',triggerAllSplashes);
  }else{
    triggerAllSplashes();
  }
  window.addEventListener('load',function(){ setTimeout(triggerAllSplashes,120); },{passive:true});
})();


/* Watan User Panel 1.2.33 - hard one-shot liquid wave on actual liquid layers */
(function(){
  function ensureLiquidLayers(meter){
    if(!meter) return;
    if(!meter.querySelector('.wup-liquid-wave-surface.is-back')){
      var back=document.createElement('i');
      back.className='wup-liquid-wave-surface is-back';
      back.setAttribute('aria-hidden','true');
      meter.insertBefore(back,meter.firstChild);
    }
    if(!meter.querySelector('.wup-liquid-wave-surface.is-front')){
      var front=document.createElement('i');
      front.className='wup-liquid-wave-surface is-front';
      front.setAttribute('aria-hidden','true');
      var backNode=meter.querySelector('.wup-liquid-wave-surface.is-back');
      meter.insertBefore(front,backNode ? backNode.nextSibling : meter.firstChild);
    }
  }
  function hardSplash(meter){
    if(!meter || !meter.matches('.wup-liquid-meter[data-fill]')) return;
    ensureLiquidLayers(meter);
    meter.classList.add('wup-liquid-enhanced');
    var target=parseFloat(meter.getAttribute('data-fill') || '0');
    if(!isFinite(target)) target=0;
    target=Math.max(0,Math.min(100,target));
    var level=target >= 90 ? 92 : target;
    meter.style.setProperty('--wup-liquid-level', level + '%');
    meter.style.setProperty('--wup-fill', target + '%');

    // Restart the actual layer animation even when browser cached the page.
    meter.classList.remove('wup-liquid-force-splash');
    void meter.offsetWidth;
    meter.classList.add('wup-liquid-force-splash');

    window.setTimeout(function(){
      meter.classList.remove('wup-liquid-force-splash','wup-liquid-intro-splash');
    }, 3100);
  }
  function run(){
    document.querySelectorAll('.wup-liquid-meter[data-fill]').forEach(function(meter, index){
      window.setTimeout(function(){ hardSplash(meter); }, 260 + (index * 90));
    });
  }
  if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded',run);
  }else{
    run();
  }
  window.addEventListener('load',function(){ setTimeout(run,180); },{passive:true});
})();


/* Watan User Panel 1.2.34 - smoother one-shot liquid wave */
(function(){
  function ensureLiquidLayers(meter){
    if(!meter) return;
    if(!meter.querySelector('.wup-liquid-wave-surface.is-back')){
      var back=document.createElement('i');
      back.className='wup-liquid-wave-surface is-back';
      back.setAttribute('aria-hidden','true');
      meter.insertBefore(back,meter.firstChild);
    }
    if(!meter.querySelector('.wup-liquid-wave-surface.is-front')){
      var front=document.createElement('i');
      front.className='wup-liquid-wave-surface is-front';
      front.setAttribute('aria-hidden','true');
      var backNode=meter.querySelector('.wup-liquid-wave-surface.is-back');
      meter.insertBefore(front,backNode ? backNode.nextSibling : meter.firstChild);
    }
  }
  function softSplash(meter){
    if(!meter || !meter.matches('.wup-liquid-meter[data-fill]')) return;
    ensureLiquidLayers(meter);
    meter.classList.add('wup-liquid-enhanced');
    var target=parseFloat(meter.getAttribute('data-fill') || '0');
    if(!isFinite(target)) target=0;
    target=Math.max(0,Math.min(100,target));
    var level=target >= 90 ? Math.max(94, Math.min(98, target)) : target;
    meter.style.setProperty('--wup-liquid-level', level + '%');
    meter.style.setProperty('--wup-fill', target + '%');
    meter.classList.remove('wup-liquid-force-splash','wup-liquid-intro-splash','wup-liquid-soft-splash');
    void meter.offsetWidth;
    meter.classList.add('wup-liquid-soft-splash');
    clearTimeout(meter._wupSoftSplashTimer);
    meter._wupSoftSplashTimer = window.setTimeout(function(){
      meter.classList.remove('wup-liquid-soft-splash');
    }, 2400);
  }
  function run(){
    document.querySelectorAll('.wup-liquid-meter[data-fill]').forEach(function(meter, index){
      window.setTimeout(function(){ softSplash(meter); }, 160 + (index * 70));
    });
  }
  if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', run);
  }else{
    run();
  }
  window.addEventListener('load', function(){ window.setTimeout(run, 120); }, {passive:true});
})();


/* Watan User Panel 1.2.35 - single smooth liquid timeline, no repeated restarts */
(function(){
  function ensureWaveBand(meter){
    if(!meter) return null;
    var band = meter.querySelector('.wup-liquid-timeline-wave');
    if(!band){
      band = document.createElement('i');
      band.className = 'wup-liquid-timeline-wave';
      band.setAttribute('aria-hidden','true');
      var number = meter.querySelector('span');
      if(number){ meter.insertBefore(band, number); }
      else { meter.appendChild(band); }
    }
    return band;
  }
  function normalizeLevel(meter){
    var target = parseFloat(meter.getAttribute('data-fill') || '0');
    if(!isFinite(target)) target = 0;
    target = Math.max(0, Math.min(100, target));
    var level = target >= 90 ? Math.max(94, Math.min(98, target)) : target;
    meter.style.setProperty('--wup-liquid-level', level + '%');
    meter.style.setProperty('--wup-fill', target + '%');
    if(target >= 90){ meter.classList.add('wup-liquid-full'); }
    else { meter.classList.remove('wup-liquid-full'); }
  }
  function fitNumber(meter){
    var span = meter.querySelector('span');
    if(!span) return;
    var len = (span.textContent || '').replace(/\s/g,'').length;
    meter.classList.toggle('wup-liquid-number-long', len >= 4 && len < 7);
    meter.classList.toggle('wup-liquid-number-xlong', len >= 7);
  }
  function runMeter(meter, index){
    if(!meter || !meter.matches('.wup-liquid-meter[data-fill]')) return;
    if(meter.dataset.wupTimelineDone === '1') return;
    meter.dataset.wupTimelineDone = '1';
    normalizeLevel(meter);
    fitNumber(meter);
    ensureWaveBand(meter);
    meter.classList.remove('wup-liquid-force-splash','wup-liquid-intro-splash','wup-liquid-soft-splash','wup-liquid-wave');
    meter.classList.add('wup-liquid-enhanced','wup-liquid-timeline-active');
    void meter.offsetWidth;
    window.setTimeout(function(){
      meter.classList.add('wup-liquid-timeline-running');
    }, 30 + (index * 70));
    window.setTimeout(function(){
      meter.classList.remove('wup-liquid-timeline-active','wup-liquid-timeline-running','wup-liquid-force-splash','wup-liquid-intro-splash','wup-liquid-soft-splash','wup-liquid-wave');
      meter.classList.add('wup-liquid-timeline-done');
    }, 4550 + (index * 70));
  }
  function runAll(){
    document.querySelectorAll('.wup-liquid-meter[data-fill]').forEach(runMeter);
  }
  function suppressOldRestarts(){
    document.querySelectorAll('.wup-liquid-meter[data-fill]').forEach(function(meter){
      if(meter.classList.contains('wup-liquid-timeline-active') || meter.classList.contains('wup-liquid-timeline-done')){
        meter.classList.remove('wup-liquid-force-splash','wup-liquid-intro-splash','wup-liquid-soft-splash','wup-liquid-wave');
      }
    });
  }
  if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', function(){ window.setTimeout(runAll, 520); });
  }else{
    window.setTimeout(runAll, 520);
  }
  window.addEventListener('load', function(){
    window.setTimeout(runAll, 760);
    var until = Date.now() + 6500;
    var timer = window.setInterval(function(){
      suppressOldRestarts();
      if(Date.now() > until){ window.clearInterval(timer); }
    }, 120);
  }, {passive:true});
})();


/* Watan User Panel 1.2.37 - icon style picker cards */
(function($){
  $(document).on('click','[data-wup-icon-style-option]',function(){
    var $card = $(this);
    var value = $card.attr('data-wup-icon-style-option') || 'default';
    var $form = $card.closest('form');
    var $field = $form.find('[name="icon_style"]');
    $field.val(value).trigger('change');
    $form.find('[data-wup-icon-style-option]').removeClass('is-active');
    $card.addClass('is-active');
  });
  $(document).on('change','[name="icon_style"]',function(){
    var value = $(this).val() || 'default';
    var $form = $(this).closest('form');
    $form.find('[data-wup-icon-style-option]').removeClass('is-active');
    $form.find('[data-wup-icon-style-option="' + value + '"]').addClass('is-active');
  });
})(jQuery);

/* Watan User Panel 1.2.40 - custom subscription calculator range drag fix */
(function($){
  function clamp(n,min,max){
    n=parseInt(n,10);
    if(isNaN(n)) n=min;
    return Math.max(min,Math.min(max,n));
  }
  function fmt(n){
    try{return Number(n).toLocaleString('fa-IR');}
    catch(e){return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ',');}
  }
  function pairValue($range,$number,changed){
    var min=parseInt($range.attr('min')||$number.attr('min')||'0',10);
    var max=parseInt($range.attr('max')||$number.attr('max')||'0',10);
    var fromRange = changed && $range.length && changed === $range.get(0);
    var raw = fromRange ? $range.val() : ($number.val() !== '' ? $number.val() : $range.val());
    var value = clamp(raw,min,max);
    $range.val(value);
    $number.val(value);
    return value;
  }
  function setRangeFill($range,value){
    if(!$range || !$range.length) return;
    var min=parseFloat($range.attr('min')||'0');
    var max=parseFloat($range.attr('max')||'100');
    var percent = max > min ? ((parseFloat(value)-min)/(max-min))*100 : 0;
    percent = Math.max(0,Math.min(100,percent));
    $range.css('--wup-range-progress', percent + '%');
  }
  function updateCustomPlan($box,changed){
    var monthPrice=parseInt($box.attr('data-month-price')||'0',10)||0;
    var moviePrice=parseInt($box.attr('data-movie-price')||'0',10)||0;
    var refPrice=parseInt($box.attr('data-ref-price')||'0',10)||0;
    var $months=$box.find('[data-wup-custom-months]');
    var $monthsN=$box.find('[data-wup-custom-months-number]');
    var $movies=$box.find('[data-wup-custom-movies]');
    var $moviesN=$box.find('[data-wup-custom-movies-number]');
    var $refs=$box.find('[data-wup-custom-refs]');
    var $refsN=$box.find('[data-wup-custom-refs-number]');
    var months=pairValue($months,$monthsN,changed);
    var movies=pairValue($movies,$moviesN,changed);
    var refs=pairValue($refs,$refsN,changed);
    setRangeFill($months,months);
    setRangeFill($movies,movies);
    setRangeFill($refs,refs);
    $box.find('[data-wup-custom-months-out]').text(fmt(months));
    $box.find('[data-wup-custom-movies-out]').text(fmt(movies));
    $box.find('[data-wup-custom-refs-out]').text(fmt(refs));
    $box.find('[data-wup-custom-months-field]').val(months);
    $box.find('[data-wup-custom-movies-field]').val(movies);
    $box.find('[data-wup-custom-refs-field]').val(refs);
    var total=(months*monthPrice)+(movies*moviePrice)+(refs*refPrice);
    $box.find('[data-wup-custom-total]').text(fmt(total));
  }
  $(document).on('input change pointerup touchend mouseup','.wup-custom-plan input',function(){
    updateCustomPlan($(this).closest('.wup-custom-plan'),this);
  });
  $(function(){ $('.wup-custom-plan').each(function(){ updateCustomPlan($(this),null); }); });
})(jQuery);
