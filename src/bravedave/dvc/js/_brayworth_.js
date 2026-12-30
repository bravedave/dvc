/**
 * Copyright (c) 2026 David Bray
 * Licensed under the MIT License. See LICENSE file for details.
 **/

if (!window._brayworth_) {

  window._brayworth_ = srch => {
    let _ = _brayworth_;
    /**
     * this is jQuery like .. ish, working on it
     */
    if (!!srch) {
      if (/^#[a-z][a-z0-9_\-]*$/i.test(String(srch))) {
        srch = String(srch).substring(1);

        if (_.debug) console.log('document.getElementById(', srch, ')');

        return document.getElementById(srch);
      }
      else if (/^\.[a-z]/.test(String(srch))) {
        srch = String(srch).substring(1);

        if (_.debug) console.log('document.getElementsByClassName(', srch, ')');

        let col = document.getElementsByClassName(srch);
        let r = [];
        for (let i = 0; i < col.length; i++) {
          r.push(col[i]);
        }
        return r;
      }
      else {

        if (_.debug) console.log('document.querySelectorAll(', srch, ')');

        return document.querySelectorAll(srch);
      }
    }

    return (_);
  };
}

(_ => {
  _.version = 1.0;
  _.locale = 'en-AU'
  _._brayworth_ = true;
  _.currentUser = false;
  _.debug = false;
  _.logon_retrieve_password = false;
  _.templates = {};

  _.asLocaleDate = ansi => {

    let d = _.dayjs(ansi);
    if (d.isValid() && d.unix() > 0) return d.format('L');
    return '';
  };

  _.asLocaleNumber = (n, fractions = 2, parenthesesForNegative = false, locale = null) => {

    if (n == 0) n = 0;  // -0 also == 0, but prints -0
    if (!locale) locale = _.locale;

    if (parenthesesForNegative && n < 0) {

      const formatted = Number(Math.abs(n)).toLocaleString(locale, {
        minimumFractionDigits: fractions,
        maximumFractionDigits: fractions
      });
      return `(${formatted})`;
    }

    return Number(n).toLocaleString(locale, {
      minimumFractionDigits: fractions,
      maximumFractionDigits: fractions
    });
  };

  _.asLocaleCurrency = (n, fractions = 2, locale = null, currency = "AUD") => {

    if (n == 0) n = 0;  // -0 also == 0, but prints -0
    if (!locale) locale = _.locale;

    return Number(n).toLocaleString(locale, {
      style: "currency",
      currency: currency
    });
  };

  _.sanitize = _.esc = s => String(s).escape();
  /**
   * https://stackoverflow.com/questions/18749591/encode-html-entities-in-javascript
   *
   * is probably a better solution at
   * => https://stackoverflow.com/questions/1354064/how-to-convert-characters-to-html-entities-using-plain-javascript/23831239#23831239
   */
  _.encodeHTMLEntities = s => s.replace(/[\u00A0-\u9999<>\&"]/g, i => '&#' + i.charCodeAt(0) + ';');

  _.bootstrap = {

    v4: {
      v5: html => {

        html = String(html).replace(/data-dismiss/g, 'data-bs-dismiss');
        html = String(html).replace(/data-toggle/g, 'data-bs-toggle');
        html = String(html).replace(/data-target/g, 'data-bs-target');

        let o = $(html);

        o.find('.close')
          .addClass('btn-close')
          .removeClass('close')
          .empty();

        o.find('.btn-close').parent().attr('data-bs-theme', 'dark')

        o.find('.input-group-text').each((i, el) => {

          let _el = $(el);
          let parent = _el.parent();

          if (!parent.hasClass('input-group')) {

            _el.unwrap();
            parent.remove();
          }
        });

        o.find('.input-group-append > *, .input-group-prepend > *')
          .each((i, el) => $(el).unwrap());

        o.find('select.custom-select')
          .removeClass('custom-select').addClass('form-select');
        o.find('.text-left').removeClass('text-left').addClass('text-start');
        o.find('.text-right').removeClass('text-right').addClass('text-end');
        o.find('.ml-auto').removeClass('ml-auto').addClass('ms-auto');
        o.find('.ml-0').removeClass('ml-0').addClass('ms-0');
        o.find('.ml-1').removeClass('ml-1').addClass('ms-1');
        o.find('.ml-2').removeClass('ml-2').addClass('ms-2');
        o.find('.ml-3').removeClass('ml-3').addClass('ms-3');
        o.find('.mr-auto').removeClass('mr-auto').addClass('me-auto');
        o.find('.accordion .card').removeClass('card').addClass('accordion-item');

        let s = o[0].outerHTML;
        return s;
      }
    },
    v5: {
      v4: html => {

        html = String(html).replace(/data-bs-dismiss/g, 'data-dismiss');
        html = String(html).replace(/data-bs-toggle/g, 'data-toggle');
        html = String(html).replace(/data-bs-target/g, 'data-target');

        let o = $(html);

        o.find('.btn-close').parent().removeAttr('data-bs-theme')
        o.find('.input-group-text').each((i, el) => {

          let _el = $(el);
          let parent = _el.parent();

          if (!(parent.hasClass('input-group-prepend') || parent.hasClass('input-group-append'))) {

            _el.wrap('<div class="input-group-append"></div>');
          }
        });

        o.find('select.form-select')
          .removeClass('form-select').addClass('custom-select');
        o.find('.text-start').removeClass('text-start').addClass('text-left');
        o.find('.text-end').removeClass('text-end').addClass('text-right');
        o.find('.ms-auto').removeClass('ms-auto').addClass('ml-auto');
        o.find('.ms-0').removeClass('ms-0').addClass('ml-0');
        o.find('.ms-1').removeClass('ms-1').addClass('ml-1');
        o.find('.ms-2').removeClass('ms-2').addClass('ml-2');
        o.find('.ms-3').removeClass('ms-3').addClass('ml-3');
        o.find('.me-auto').removeClass('me-auto').addClass('mr-auto');

        let s = o[0].outerHTML;
        return s;
      }
    },
    version: () => {

      if (undefined != window.bootstrap) {

        if (!!bootstrap.Alert) {

          if (/^5/.test(bootstrap.Alert.VERSION)) return 5;
          if (/^4/.test(bootstrap.Alert.VERSION)) return 4;
          if (/3/.test(bootstrap.Alert.VERSION)) return 3;
        }
      }

      return 0;
    }
  };

  _.bootstrap_version = _.bootstrap.version;
  _.bootstrap_version.extended = () => {

    if (undefined != window.bootstrap) {

      if (!!bootstrap.Alert) return bootstrap.Alert.VERSION;
    }

    return 0;
  };

  _.darkMode = () => window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
  _.darkMode.matchTheme = () => { if (_.darkMode()) document.documentElement.dataset.bsTheme = 'dark'; };

  _.REMtoPX = i => {
    let rem = parseFloat(getComputedStyle($(':root')[0]).fontSize);
    return (rem * i);

  };

  _.desktop = {
    width: 64,
    height: 32,
    isSmall: () => {
      if ($(window).width() < _.REMtoPX(_.desktop.width)) return true;
      if ($(window).height() < _.REMtoPX(_.desktop.height)) return true;

      return false;

    }

  };

  _.mobileErrorHandler = (a, b, c, d, e) => {
    _.growlError(`msg(${c}): ${a}`);

    // console.log(`message: ${a}`);
    // console.log(`source: ${b}`);
    // console.log(`lineno: ${c}`);
    // console.log(`colno: ${d}`);
    // console.log(`error: ${e}`);

    // return true;
  };

  _.ready = fn => {

    switch (document.readyState) {

      case "loading":
        // console.log('document ready state : ', document.readyState);
        document.addEventListener('DOMContentLoaded', () => fn(_brayworth_), { once: true });
        break;

      default:
        fn(_brayworth_);
        break
    }
  };

  _.timezone = '';

  _.table = {};

  $(document).on('content-load', (e, j) => {
    const els = [
      'header',
      'nav',
      'main',
      'footer'
    ];

    $.each(j, (k, v) => {

      if (els.indexOf(k) > -1) {

        fetch(v)
          .then(response => response.text())
          .then(html => {

            let _k = $('body >' + k);

            _k.html(html);
            $('a[wapp-role="navigation"]', _k).each((i, el) => {
              $(el).on('click', function (e) {
                e.stopPropagation(); e.preventDefault();

                let _me = $(this);
                let _data = _me.data();
                // console.log( _data);

                let o = {};
                o[_data.target] = _data.url;
                // console.log( o);

                $(document).trigger('content-load', o);
              });
            });
          });
      }
    });
  });

  /**
   * https://stackoverflow.com/questions/6139225/how-to-detect-a-long-touch-pressure-with-javascript-for-android-and-iphone
   */
  _.longTouchDetector_timeout = 1200;

  _.longTouchDetector = (element, evt) => {

    element
      .css({
        '-webkit-user-select': 'none'
      })
      .on('touchstart', function (e) {

        if (!!this.dataset.pressTimer) {

          // Cancel the timeout if the mouseup event fires.
          clearTimeout(this.dataset.pressTimer);
          delete this.dataset.pressTimer;
        }

        // Start counting when the mousedown event fires.
        this.dataset.pressTimer =
          setTimeout(() => evt.call(this, e), _.longTouchDetector_timeout);
        _.hideContexts();
      })
      .on('touchend', function (e) {

        if (!!this.dataset.pressTimer) {

          // Cancel the timeout if the mouseup event fires.
          clearTimeout(this.dataset.pressTimer);
          delete this.dataset.pressTimer;
        }
      });
  };

  _.ready(() => {
    dayjs.extend(dayjs_plugin_localeData);
    dayjs.extend(dayjs_plugin_localizedFormat);
    dayjs.extend(dayjs_plugin_utc);
    dayjs.extend(dayjs_plugin_timezone);
    dayjs.extend(dayjs_plugin_updateLocale);
    dayjs.extend(dayjs_plugin_isBetween);
    dayjs.extend(dayjs_plugin_isSameOrBefore);
    dayjs.extend(dayjs_plugin_isSameOrAfter);
    dayjs.extend(dayjs_plugin_advancedFormat);
    // dayjs.extend(dayjs_plugin_duration);

    if ('' !== _.timezone) {
      dayjs.tz.setDefault(_.timezone);

      if (/^Australia/.test(_.timezone)) {
        dayjs.updateLocale('en', {
          formats: {
            LT: "h:mm A",
            LTS: "h:mm:ss A",
            L: "DD/MM/YYYY",
            l: "D/M/YYYY",
            LL: "MMMM D YYYY",
            ll: "MMM D YYYY",
            LLL: "MMMM D YYYY h:mm A",
            lll: "MMM D YYYY h:mm A",
            LLLL: "dddd, MMMM D YYYY h:mm A",
            llll: "ddd, MMM D YYYY h:mm A"
          }
        });
      }
    }
  });

  _.dayjs = (a, b, c, d) => {
    let r = false;

    if ('DD/MM/YYYY' == b) {

      let _a = String(a).split('/');
      if (3 == _a.length) {
        // console.log( _a, Number( _a[1]));

        _a[1] = Number(_a[1]) - 1; //Javascript months are 0-11
        // console.log( _a);
        a = new Date(_a[2], _a[1], _a[0]);
      }
    }

    r = dayjs(a, b, c, d);
    if (!!r.tz && '' !== _.timezone) r.tz(_.timezone);
    return r;
  };

  _.asDayJS = d => new Promise(resolve => {
    let djs = _.dayjs(d);
    if (djs.isValid() && djs.unix() > 0) resolve(djs);
  });

  // https://blog.saviomartin.com/20-killer-javascript-one-liners
  // _.isDateValid = (...val) => !Number.isNaN(new Date(...val).valueOf());
  _.isDateValid = s => {

    if (!s) return false;

    let d = _.dayjs(s);
    if (d.isValid() && d.unix() > 0) return true;

    return false;
  };

  _.getMeta = (mName) => {
    let metas = document.getElementsByTagName('meta');

    for (let i = 0; i < metas.length; i++) {
      if (metas[i].getAttribute('name') === mName) {

        return metas[i].getAttribute('content');
      }

    }

    return '';
  }

  _.moment = (a, b, c, d) => {
    /**
    * if you call this and the moment library
    * is undefined it will error (der)
    *
    * The intention is that:
    *	a. the library will be loaded
    *	b. you could/will redefine this function to control
    * 		 the timezone being operated in
    */

    let r = moment(a, b, c, d);
    // d.utcOffset( desirable timezone);
    return (r);

  };

  _.nav = (_url, withProtocol) => {
    if (_.browser.isIPhone) {
      $(window).on('pagehide', () => _.hourglass.off());

    }
    else {
      $(window).on('unload', () => _.hourglass.off());

    };

    _.hourglass.on();
    window.location.href = _.url(_url, withProtocol);

  };

  const generateRandomInt = (min, max) => {
    return Math.floor((Math.random() * (max + 1 - min)) + min);
  };

  // https://dev.to/ovi/20-javascript-one-liners-that-will-help-you-code-like-a-pro-4ddc
  _.randomString = () => 'abcdefghijklmnopqrstuvwxyz'.charAt(generateRandomInt(0, 25)) + Math.random().toString(36).slice(2)

  _.timer = () => {
    return (new function () {
      this.start = new Date();
      this.elapsed = () => {
        let now = new Date();
        let timeDiff = now - this.start; //in ms

        timeDiff /= 10; // strip the ms
        return Math.round(timeDiff) / 100; // return seconds
      };

    });

  };

  _.pdflib = () => {

    return 'undefined' == typeof PDFLib ?
      new Promise(resolve => {

        _.get.script(_.url("assets/pdflib/"))
          .then(() => resolve());
      }) :
      Promise.resolve();
  };

  const _tiny_ = () => {

    if ('undefined' == typeof tinyMCE) {

      if (_.tiny.preference == 8) {

        return _.tiny8();
      } else {

        return new Promise(resolve => {

          _.get.script(_.url("js/tinymce5/")).then(() => {

            _.tiny.preference = tinyMCE.version ?? tinyMCE.majorVersion;
            resolve();
          });
        });
      }
    } else {

      return Promise.resolve(tinyMCE);
    }
  };

  const _tiny8_ = () => new Promise((resolve, reject) => {

    if ('undefined' == typeof tinyMCE) {

      import('/js/tiny8').then(({
        tiny8
      }) => tiny8().then(tinymce => {

        _.tiny.preference = tinymce.majorVersion;
        resolve(tinymce);
      }));
    } else {

      '8' == tinyMCE.version ? resolve(tinyMCE) : reject('Incompatible TinyMCE version');
    }
  });

  const _tinyAdaptOptions_ = options => {

    if (Number(window.tinyMCE?.majorVersion) >= 8) {

      const useDarkMode = window.matchMedia?.('(prefers-color-scheme: dark)').matches ?? false;

      options.plugins ??= 'image table autolink advlist lists link';
      options.toolbar ??= 'undo redo | bold italic | align numlist bullist outdent indent blockquote table | styles fontfamily fontsize | forecolor backcolor';
      options.skin ??= useDarkMode ? 'oxide-dark' : 'oxide';
      options.content_css ??= useDarkMode ? 'dark' : 'default';
      options.license_key ??= 'gpl';

      if (options.toolbar.includes('styleselect')) {
        options.toolbar = options.toolbar.replace('styleselect', 'styles');
      }

      if (options.toolbar.includes('fontselect')) {
        options.toolbar = options.toolbar.replace('fontselect', 'fontfamily');
      }

      if (options.toolbar.includes('fontsizeselect')) {
        options.toolbar = options.toolbar.replace('fontsizeselect', 'fontsize');
      }

      // plugins cannot contain invalid plugin names
      const validPlugins = [
        'autolink',
        'image',
        'link',
        'table',
        'lists',
        'advlist',
        'preview',
        'importcss',
        'searchreplace',
        'autosave',
        'save',
        'directionality',
        'code',
        'visualblocks',
        'visualchars',
        'fullscreen',
        'media',
        'codesample',
        'charmap',
        'pagebreak',
        'nonbreaking',
        'anchor',
        'insertdatetime',
        'wordcount',
        'help',
        'quickbars',
        'emoticons',
        'accordion',
      ];
      options.plugins = options.plugins.split(' ').filter(plugin => validPlugins.includes(plugin)).join(' ');

      /*
        plugins:
          ☑️ autolink
          ☑️ image
          ☑️ link
          ☑️ table
          ☑️ lists
          ➕ advlist
          * preview
          * importcss
          * searchreplace
          * autosave
          * save
          * directionality
          * code visualblocks visualchars fullscreen
          * media codesample charmap pagebreak nonbreaking anchor insertdatetime wordcount help charmap quickbars emoticons accordion',

        editimage_cors_hosts: ['picsum.photos'],
        menubar: 'file edit view insert format tools table help',
        toolbar:
          ☑️ undo
          ☑️ redo
          ☑️ bold
          ☑️ italic
          ☑️ align
          ☑️ numlist
          ☑️ bullist
          ☑️ outdent
          ☑️ indent
          ➕ blockquote
          ☑️ table
          ☑️ fontfamily
          ☑️ fontsize
          ☑️ forecolor
          ☑️ backcolor
            | link image | media | lineheight|  removeformat | charmap emoticons | code fullscreen preview | save print | pagebreak anchor codesample | ltr rtl",
          accordion accordionremove | blocks | underline strikethrough |

          autosave_ask_before_unload: true,
        autosave_interval: '30s',
        autosave_prefix: '{path}{query}-{id}-',
        autosave_restore_when_empty: false,
        autosave_retention: '2m',
        image_advtab: true,
      */
    }

    return options;
  };

  _.tiny = _tiny_;
  _.tiny8 = _tiny8_;
  _.tiny.preference = 0;
  _.tiny.adaptOptions = _tinyAdaptOptions_;

  _.quill = () => {

    $('head').append('<link rel="stylesheet" href="' + _.url("assets/quill/css") + '" />');
    return 'undefined' == typeof tinyMCE ?
      new Promise(resolve => {

        _.get.script(_.url("assets/quill/js"))
          .then(() => resolve());
      }) :
      Promise.resolve();

  };

  _.urlwrite = _.url = (_url, withProtocol) => {

    if ('undefined' == typeof _url) _url = '';
    const prefix = !!withProtocol ? location.protocol + '//' : '/'
    return (prefix + _url);
  };
})(_brayworth_);
