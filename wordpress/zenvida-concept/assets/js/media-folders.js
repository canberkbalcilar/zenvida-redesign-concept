/* Folders in the media library (inc/media-folders.php):
   a Folder box in every media window, uploads that follow the chosen folder,
   "Move to folder" for ticked files, and the folder bar on Media → Library. */
(function ($) {
  var F = window.ZV_FOLDERS;
  if (!F || !$) return;
  var last = F.now || '';      // the folder chosen last, '' = all, F.none = not in a folder
  var bySlug = function (slug) { for (var i = 0; i < F.list.length; i++) if (F.list[i].slug === slug) return F.list[i]; return null; };
  var esc = function (s) { return $('<i>').text(s).html(); };

  /* The folder a new upload goes into. */
  var target = function () {
    var el = $('select.zv-folder-filter:visible').first();
    var v = el.length ? String(el.val() || '').replace(/^f:/, '') : last;
    return v && v !== F.none && v !== 'all' && bySlug(v) ? v : '';
  };
  var stamp = function (up) {
    var p = up.settings.multipart_params = up.settings.multipart_params || {};
    var plain = $('#zv-folder-up');
    var v = plain.length ? String(plain.val() || '') : target();
    if (v) p.zv_folder = v; else delete p.zv_folder;
  };

  /* The folder bar on Media → Library. */
  var bar = function () { return $('#zvFolders'); };
  var mark = function (slug) {
    bar().find('a[data-folder]').each(function () {
      var on = String($(this).data('folder')) === String(slug || '');
      $(this).toggleClass('is-on', on).attr('aria-current', on ? 'true' : null);
    });
  };
  var counts = function (list) {
    F.list = list;
    bar().find('a[data-folder]').each(function () {
      var f = bySlug(String($(this).data('folder')));
      if (f) $(this).find('span').text(f.count);
    });
  };

  /* Media → Add new (the plain uploader). */
  $(function () {
    var tries = 0;
    var hook = function () { // WordPress makes its uploader a moment after the page is ready
      if (window.uploader && window.uploader.bind) window.uploader.bind('BeforeUpload', stamp);
      else if (tries++ < 40) setTimeout(hook, 250);
    };
    if ($('#zv-folder-up').length) hook();
  });

  if (!window.wp || !wp.media || !wp.media.view || !wp.media.view.AttachmentFilters || !wp.media.view.AttachmentsBrowser) return;

  /* Uploads from every media window. */
  if (wp.Uploader && wp.Uploader.prototype) {
    var init = wp.Uploader.prototype.init;
    wp.Uploader.prototype.init = function () {
      if (init) init.apply(this, arguments);
      try { this.uploader.bind('BeforeUpload', stamp); } catch (e) {}
    };
  }

  /* The Folder box. */
  var Filter = wp.media.view.AttachmentFilters.extend({
    id: 'zv-folder-filter',
    className: 'attachment-filters zv-folder-filter',
    attributes: { 'aria-label': F.t.label },
    createFilters: function () {
      var f = { all: { text: esc(F.t.all), props: { zv_folder: '' }, priority: 10 } };
      for (var i = 0; i < F.list.length; i++) f['f:' + F.list[i].slug] = { text: esc(F.list[i].name), props: { zv_folder: F.list[i].slug }, priority: 20 + i };
      f['f:' + F.none] = { text: esc(F.t.none), props: { zv_folder: F.none }, priority: 9999 };
      this.filters = f;
    },
    select: function () {
      var v = this.model.get('zv_folder') || '';
      this.$el.val(v && this.filters['f:' + v] ? 'f:' + v : 'all');
      last = v;
      mark(v);
    },
    change: function () {
      var f = this.filters[this.el.value];
      if (f) this.model.set(f.props);
    }
  });

  /* "Move to folder" for the files ticked with Bulk select (grid view). */
  var Move = wp.media.View.extend({
    tagName: 'select',
    className: 'zv-folder-move',
    attributes: { 'aria-label': F.t.move },
    events: { change: 'move' },
    render: function () {
      var h = '<option value="">' + esc(F.t.move) + '</option>';
      for (var i = 0; i < F.list.length; i++) h += '<option value="' + esc(F.list[i].slug) + '">' + esc(F.list[i].name) + '</option>';
      this.$el.html(h + '<option value="' + esc(F.none) + '">' + esc(F.t.out) + '</option>');
      return this;
    },
    say: function (text) {
      var first = this.$el.find('option').first(), el = this.el;
      first.text(text); el.value = '';
      setTimeout(function () { first.text(F.t.move); }, 2500);
    },
    move: function () {
      var to = this.el.value, self = this, c = this.controller;
      var sel = c.state().get('selection'), ids = sel ? sel.pluck('id') : [];
      if (!to) return;
      if (!ids.length) { this.el.value = ''; return; }
      this.el.disabled = true;
      $.post(F.ajax, { action: 'zv_folder_move', _wpnonce: F.nonce, folder: to, ids: ids }).done(function (r) {
        if (!r || !r.success) { self.say(F.t.fail); return; }
        counts(r.data.folders);
        self.say(F.t.moved + ': ' + r.data.moved);
        sel.reset();
        if (c.isModeActive && c.isModeActive('select')) c.deactivateMode('select').activateMode('edit');
        var lib = c.state().get('library');
        if (lib && lib.props) lib.props.set({ zvr: Date.now() }); // ask the server again, so the list is right
      }).fail(function () { self.say(F.t.fail); }).always(function () { self.el.disabled = false; });
    }
  });

  var Browser = wp.media.view.AttachmentsBrowser;
  wp.media.view.AttachmentsBrowser = Browser.extend({
    createToolbar: function () {
      Browser.prototype.createToolbar.apply(this, arguments);
      if (!F.list.length || !this.toolbar || !this.collection || !this.collection.props) return;
      if (wp.media.view.Label) this.toolbar.set('zvFolderLabel', new wp.media.view.Label({ value: F.t.by, attributes: { 'for': 'zv-folder-filter' }, priority: -72 }).render());
      this.toolbar.set('zvFolder', new Filter({ controller: this.controller, model: this.collection.props, priority: -72 }).render());
      if (this.controller.isModeActive && this.controller.isModeActive('grid')) {
        this.toolbar.set('zvFolderMove', new Move({ controller: this.controller, priority: -50 }).render());
      }
    }
  });

  /* Media → Library, grid view: a click on a folder changes the list without a new page. */
  $(document).on('click', '#zvFolders a[data-folder]', function (e) {
    var frame = wp.media.frame, lib = frame && frame.state && frame.state() && frame.state().get('library');
    if (!lib || !lib.props || !$('.media-frame.mode-grid').length) return; // list view: the link itself works
    e.preventDefault();
    var slug = String($(this).data('folder') || '');
    lib.props.set({ zv_folder: slug });
    last = slug; mark(slug);
    try {
      var u = new URL(location.href);
      if (slug) u.searchParams.set('zv_folder', slug); else u.searchParams.delete('zv_folder');
      history.replaceState(null, '', u.toString());
    } catch (err) {}
  });
})(window.jQuery);
