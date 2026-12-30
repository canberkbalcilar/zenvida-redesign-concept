/* ZenVida blocks — editor UI. Front-end markup is rendered in PHP (inc/blocks.php). */
(function (wp) {
  const { registerBlockType } = wp.blocks;
  const { createElement: h, Fragment } = wp.element;
  const { RichText, InspectorControls, MediaUpload, MediaUploadCheck, useBlockProps, useInnerBlocksProps, InnerBlocks } = wp.blockEditor;
  const { PanelBody, TextControl, TextareaControl, SelectControl, ToggleControl, Button, RangeControl, Notice } = wp.components;
  const SSR = wp.serverSideRender;
  const E = window.ZV_EDITOR || { icons: {}, img: {} };

  /* ---------- helpers ---------- */
  const upd = (p, k) => v => p.setAttributes({ [k]: v });
  const RT = (p, k, tag, cls, ph, plain) => h(RichText, {
    tagName: tag, className: cls, value: p.attributes[k], onChange: upd(p, k),
    placeholder: ph || 'Write…', allowedFormats: plain ? [] : ['core/bold', 'core/italic', 'core/link'],
  });
  const Icon = name => h('span', { className: 'zv-ic', dangerouslySetInnerHTML: { __html: E.icons[name] || E.icons.star || '' } });
  const Img = (p, k, cls, fallback) => h(MediaUploadCheck, { fallback: h('img', { src: p.attributes[k] || fallback, className: cls, alt: '' }) },
    h(MediaUpload, { onSelect: m => p.setAttributes({ [k]: m.url }), allowedTypes: ['image'],
      render: ({ open }) => p.attributes[k] || fallback
        ? h('img', { src: p.attributes[k] || fallback, className: cls, alt: '', onClick: open, title: 'Click to change the image', style: { cursor: 'pointer' } })
        : h(Button, { variant: 'secondary', onClick: open, className: 'zv-img-btn' }, 'Choose image') }));

  // A colour choice in the side panel: the brand colours, two reds, and "Custom" for any other colour.
  const OFFER_COLOURS = [{ name: 'Black', color: '#191919' }, { name: 'Ivory', color: '#FFFEF8' }, { name: 'Narvik', color: '#E8E4DA' }, { name: 'Cream', color: '#F6F4EC' }, { name: 'Dark red', color: '#8A1F2B' }, { name: 'Red', color: '#E5383B' }, { name: 'Green', color: '#2F6B4F' }];
  const offerColour = (p, k, label, help) => h(wp.components.BaseControl, { key: k, label, help, __nextHasNoMarginBottom: true },
    h(wp.components.ColorPalette, { colors: OFFER_COLOURS, value: p.attributes[k] || undefined, enableAlpha: true, clearable: true, onChange: v => p.setAttributes({ [k]: v || '' }) }));

  const F = {
    text: (p, k, label, help) => h(TextControl, { key: k, label, help, value: p.attributes[k] || '', onChange: upd(p, k) }),
    area: (p, k, label, help) => h(TextareaControl, { key: k, label, help, value: p.attributes[k] || '', onChange: upd(p, k) }),
    toggle: (p, k, label) => h(ToggleControl, { key: k, label, checked: !!p.attributes[k], onChange: upd(p, k) }),
    select: (p, k, label, opts) => h(SelectControl, { key: k, label, value: p.attributes[k], options: opts.map(o => ({ value: o[0], label: o[1] })), onChange: upd(p, k) }),
    num: (p, k, label, min, max) => h(RangeControl, { key: k, label, value: p.attributes[k], min, max, onChange: upd(p, k) }),
    img: (p, k, label) => h(MediaUploadCheck, { key: k }, h(MediaUpload, {
      onSelect: m => p.setAttributes({ [k]: m.url }), allowedTypes: ['image'],
      render: ({ open }) => h('div', { className: 'zv-side-img' },
        h('p', null, label),
        p.attributes[k] ? h('img', { src: p.attributes[k], alt: '' }) : null,
        h(Button, { variant: 'secondary', onClick: open }, p.attributes[k] ? 'Replace image' : 'Choose image'),
        p.attributes[k] ? h(Button, { variant: 'link', isDestructive: true, onClick: () => p.setAttributes({ [k]: '' }) }, 'Use default') : null),
    })),
    note: text => h(Notice, { status: 'info', isDismissible: false, className: 'zv-note' }, text),
  };
  const Side = (title, ...fields) => h(InspectorControls, null, h(PanelBody, { title, initialOpen: true }, ...fields.filter(Boolean)));

  const BTN = [['dark', 'Dark'], ['light', 'Light'], ['glass', 'Glass (on photos)'], ['ghost', 'Outline'], ['sand', 'Sand']];
  const ICONS = [['sanctuary', 'Brand: Sanctuary'], ['ritual', 'Brand: Ritual'], ['culture', 'Brand: Culture'], ['herbal', 'Brand: Herbal spring'], ['hands', 'Brand: Hands massage'], ['sun', 'Brand: Sun'], ['bag', 'Brand: Shopping bag'], ['home', 'House'], ['heart', 'Heart'], ['leaf', 'Leaf'], ['wave', 'Waves'], ['moon', 'Moon'], ['walk', 'Walking'], ['star', 'Star'], ['pin', 'Location'], ['clock', 'Clock'], ['award', 'Award'], ['users', 'People'], ['check', 'Check']];
  const COLORS = [['#C9A97A', 'Sand'], ['#8E9A82', 'Sage'], ['#C79A8E', 'Rose'], ['#8d4a58', 'Plum'], ['#8FA3B0', 'Sky'], ['#4A443B', 'Ink']];

  const reg = (name, edit, inner) => registerBlockType('zv/' + name, {
    edit,
    save: inner ? () => h(InnerBlocks.Content) : () => null,
  });

  /* Server-rendered preview with fields in the sidebar */
  const ssrBlock = (name, sideTitle, fields, note) => reg(name, function (p) {
    const bp = useBlockProps({ className: 'zv-ssr' });
    return h(Fragment, null,
      Side(sideTitle, note ? F.note(note) : null, ...fields(p)),
      h('div', bp, h(SSR, { block: 'zv/' + name, attributes: p.attributes })));
  });

  /* Grid container whose children are one block type */
  const container = (name, cls, child, count, label) => reg(name, function () {
    const bp = useBlockProps({ className: cls });
    const ip = useInnerBlocksProps(bp, {
      allowedBlocks: [child], template: Array.from({ length: count }, () => [child]),
      renderAppender: () => h(InnerBlocks.ButtonBlockAppender),
    });
    return h('div', ip);
  }, true);

  /* ---------- page-level blocks ---------- */
  reg('hero', function (p) {
    const a = p.attributes, bp = useBlockProps({ className: 'hero' });
    return h(Fragment, null,
      Side('Hero',
        F.img(p, 'image', 'Background image'),
        F.text(p, 'btn1Url', 'Button 1 link'), F.select(p, 'btn1Style', 'Button 1 style', BTN),
        F.text(p, 'btn2Url', 'Button 2 link', 'Empty = rituals page'), F.select(p, 'btn2Style', 'Button 2 style', BTN),
        F.toggle(p, 'showRating', 'Show rating'), F.toggle(p, 'showOpen', 'Show "open now"'),
        F.note('Address and opening hours come from Site settings. The rating comes from Site settings → Google reviews.')),
      h('section', bp,
        h('img', { src: a.image || E.img.hero, alt: '' }),
        h('div', { className: 'wrap' },
          RT(p, 'eyebrow', 'span', 'eyebrow', 'Eyebrow', true),
          RT(p, 'title', 'h1', null, 'Headline (Shift+Enter for a new line, italic for the gold word)'),
          RT(p, 'text', 'p', null, 'Intro text'),
          h('div', { className: 'hero-ctas' }, RT(p, 'btn1Label', 'span', 'btn btn-' + a.btn1Style, 'Button', true), RT(p, 'btn2Label', 'span', 'btn btn-' + a.btn2Style, 'Button', true)),
          h('div', { className: 'hero-trust' },
            a.showRating && h('span', null, h('span', { className: 'stars' }, '★★★★★'), h('b', null, E.rating), ' from ' + E.ratingCount),
            a.showOpen && h('span', { className: 'open' }, 'Open now'),
            RT(p, 'trust1', 'span', null, 'Trust point', true), RT(p, 'trust2', 'span', null, 'Trust point', true)))));
  });

  ssrBlock('quick-book', 'Quick booking bar', p => [
    F.text(p, 'buttonLabel', 'Button label'), F.text(p, 'note1', 'Note 1'), F.text(p, 'note2', 'Note 2'), F.text(p, 'note3', 'Note 3'),
  ], 'The "What" list fills itself: the 3 most popular rituals, every area, and the quiz.');

  reg('section', function (p) {
    const a = p.attributes;
    const bp = useBlockProps({ className: 'block bg-' + a.background + (a.padTop ? '' : ' pt0') });
    const ip = useInnerBlocksProps({ className: 'zv-section-inner' }, {});
    const hasHead = a.eyebrow || a.title || a.text || a.linkLabel;
    return h(Fragment, null,
      Side('Section',
        F.select(p, 'background', 'Background', [['paper', 'Light'], ['cream', 'Cream'], ['dark', 'Dark']]),
        F.toggle(p, 'padTop', 'Space above'),
        F.text(p, 'anchor', 'Anchor', 'Lets links like #offers jump here'),
        F.text(p, 'linkUrl', 'Header link URL'),
        F.select(p, 'linkStyle', 'Header link style', [['link', 'Text link'], ['button', 'Outline button']])),
      h('section', bp, h('div', { className: 'wrap' },
        (hasHead || p.isSelected) && h('div', { className: 'sec-head' },
          h('div', null, RT(p, 'eyebrow', 'span', 'eyebrow', 'Eyebrow (optional)', true), RT(p, 'title', 'h2', null, 'Section title (optional)'), RT(p, 'text', 'p', 'lead', 'Intro text (optional)')),
          RT(p, 'linkLabel', 'span', a.linkStyle === 'button' ? 'btn btn-ghost' : 'link', 'Link (optional)', true)),
        h('div', ip))));
  }, true);

  reg('ritual-hero', function (p) {
    const a = p.attributes, bp = useBlockProps({ className: 'wrap' });
    return h(Fragment, null,
      Side('Rituals hero', F.img(p, 'image', 'Image'), F.note('The ritual shown as "Most booked" on the photo is chosen under Rituals → Most booked.'),
        F.note('"{count}" in a button is replaced by the number of rituals.')),
      h('div', bp, h('section', { className: 'hero-split' },
        h('div', null,
          RT(p, 'eyebrow', 'span', 'eyebrow', 'Eyebrow', true), RT(p, 'title', 'h1', null, 'Headline'), RT(p, 'text', 'p', 'lead', 'Intro'),
          h('div', { className: 'hero-ctas' }, RT(p, 'quizLabel', 'span', 'btn btn-dark', 'Quiz button', true), RT(p, 'btn2Label', 'span', 'btn btn-ghost', 'Button', true))),
        h('div', { className: 'hero-img' }, h('img', { src: a.image || E.img.room, alt: '' })))));
  });

  ssrBlock('ritual-listing', 'Rituals list', p => [F.toggle(p, 'showTiles', 'Show area tiles above the filters')],
    'Rituals, prices and areas come from the Rituals menu. Filters and the quiz work on the live page.');

  /* ---------- section content ---------- */
  container('area-grid', 'areas', 'zv/area-tile', 4);
  reg('area-tile', function (p) {
    const a = p.attributes, bp = useBlockProps({ className: 'area', style: { '--c': a.color } });
    return h(Fragment, null,
      Side('Area tile', F.img(p, 'image', 'Image'), F.text(p, 'url', 'Link'), F.select(p, 'color', 'Colour behind the photo', COLORS)),
      h('div', bp, a.image ? h('img', { src: a.image, alt: '' }) : null,
        h('span', { className: 't' }, h('span', null, RT(p, 'title', 'b', null, 'Title', true), RT(p, 'subtitle', 'small', null, 'Subtitle', true)), h('span', { className: 'go' }, Icon('arrow')))));
  });

  ssrBlock('need-chips', 'Need shortcuts', p => [F.text(p, 'label', 'Label')], 'Chips come from Rituals → Needs.');
  ssrBlock('signature', 'Signature rituals', p => [F.num(p, 'count', 'How many', 1, 12), F.text(p, 'cta', 'Card link label')],
    'Shows rituals ticked "Signature" in their Ritual details, most popular first.');

  reg('pillars', function (p) {
    const a = p.attributes, bp = useBlockProps({ className: 'pillars' });
    const ip = useInnerBlocksProps({ className: 'pillar-list' }, { allowedBlocks: ['zv/pillar'], template: [['zv/pillar'], ['zv/pillar'], ['zv/pillar']], renderAppender: () => h(InnerBlocks.ButtonBlockAppender) });
    return h(Fragment, null,
      Side('Image + features', F.img(p, 'image', 'Image')),
      h('div', bp,
        h('div', { className: 'photo' }, h('img', { src: a.image || E.img.roomTall, alt: '' }),
          h('div', { className: 'badge' }, RT(p, 'badgeTitle', 'b', null, 'Badge', true), RT(p, 'badgeText', 'span', null, 'Badge text', true))),
        h('div', null, RT(p, 'eyebrow', 'span', 'eyebrow', 'Eyebrow', true), RT(p, 'title', 'h2', null, 'Title'), h('div', ip))));
  }, true);
  reg('pillar', function (p) {
    const bp = useBlockProps({ className: 'pillar' });
    return h(Fragment, null, Side('Feature', F.select(p, 'icon', 'Icon', ICONS)),
      h('div', bp, h('span', { className: 'ic' }, Icon(p.attributes.icon)), h('div', null, RT(p, 'title', 'h3', null, 'Title', true), RT(p, 'text', 'p', null, 'Text'))));
  });

  reg('steps', function (p) {
    const a = p.attributes, strip = a.layout === 'strip';
    const ip = useInnerBlocksProps({ className: 'steps' + (strip ? ' strip' : '') }, {
      allowedBlocks: ['zv/step'], template: [['zv/step'], ['zv/step'], ['zv/step'], ['zv/step']],
      renderAppender: () => h(InnerBlocks.ButtonBlockAppender),
    });
    return h(Fragment, null,
      Side('Steps', F.select(p, 'layout', 'Look', [['grid', 'Boxes'], ['strip', 'One low band, with its own heading']])),
      h('div', useBlockProps({ className: strip ? 'steps-strip' : '' }),
        strip ? h('div', { className: 'ss-head' }, RT(p, 'eyebrow', 'span', 'eyebrow', 'Small line, e.g. Loyalty card', true), RT(p, 'title', 'h2', null, 'Heading')) : null,
        h('div', ip)));
  }, true);
  reg('step', function (p) {
    return h('div', useBlockProps({ className: 'step' }), RT(p, 'title', 'h3', null, 'Step title', true), RT(p, 'text', 'p', null, 'What happens'));
  });

  reg('callout', function (p) {
    const a = p.attributes;
    const side = Side('Callout', F.img(p, 'image', 'Photo (optional): turns this into a small card'), a.image ? F.text(p, 'alt', 'Describe the photo', 'For Google and blind visitors.') : null,
      a.image ? null : F.text(p, 'icon', 'Icon (emoji or symbol)'), F.text(p, 'linkUrl', 'Link URL'));
    if (a.image) {
      return h(Fragment, null, side, h('div', useBlockProps({ className: 'callout card' }), h('img', { src: a.image, alt: '' }),
        h('div', null, RT(p, 'text', 'p', null, 'Text'), RT(p, 'linkLabel', 'span', 'btn btn-dark', 'Button', true))));
    }
    return h(Fragment, null, side,
      h('div', useBlockProps({ className: 'callout' }), h('span', { className: 'ic' }, a.icon),
        RT(p, 'text', 'p', null, 'Callout text'), RT(p, 'price', 'strong', 'price', 'Price (optional)', true), RT(p, 'linkLabel', 'span', 'link', 'Link (optional)', true)));
  });

  reg('reviews', function (p) {
    const gSide = Side('Google reviews', F.toggle(p, 'google', 'Show the newest Google reviews when Google is connected (Site settings → Google reviews)'), F.num(p, 'count', 'How many Google reviews (they slide sideways)', 3, 20), F.note('The reviews below are shown when Google is not connected.'));
    const a = p.attributes, bp = useBlockProps({ className: 'reviews' });
    const ip = useInnerBlocksProps({ className: 'rev-list' }, { allowedBlocks: ['zv/review'], template: [['zv/review'], ['zv/review'], ['zv/review']], renderAppender: () => h(InnerBlocks.ButtonBlockAppender) });
    return h(Fragment, null,
      Side('Reviews', F.toggle(p, 'showSample', 'Show "sample quotes" label'), F.note('Score and review count come from Site settings, or from Google once it is connected.')),
      gSide,
      h('div', bp, h('div', null, RT(p, 'eyebrow', 'span', 'eyebrow', 'Eyebrow', true), h('div', { className: 'score' }, E.rating), h('div', { className: 'stars' }, '★★★★★'),
        h('p', { style: { color: 'var(--muted)', fontSize: '14px', margin: '8px 0 0' } }, 'From ' + E.ratingCount),
        a.showSample && h('span', { className: 'sample' }, 'Sample quotes: connect real reviews')), h('div', ip)));
  }, true);
  reg('review', function (p) {
    return h(Fragment, null, Side('Review', F.num(p, 'stars', 'Stars', 1, 5)),
      h('div', useBlockProps({ className: 'rev' }), h('div', { className: 'stars' }, '★'.repeat(p.attributes.stars || 5)),
        RT(p, 'text', 'p', null, '"What the guest said"'), h('small', null, RT(p, 'author', 'span', null, 'Name', true), ' · ', RT(p, 'source', 'span', null, 'Source', true))));
  });

  container('offers', 'offers', 'zv/offer', 4);
  reg('offer', function (p) {
    const a = p.attributes;
    return h(Fragment, null, Side('Offer card', F.text(p, 'url', 'Link'), F.toggle(p, 'featured', 'Highlight this card')),
      h('div', useBlockProps({ className: 'offer' + (a.featured ? ' feature' : '') }),
        RT(p, 'kicker', 'span', 'k', 'Label', true), RT(p, 'title', 'b', null, 'Title', true), RT(p, 'text', 'p', null, 'Description'), RT(p, 'linkLabel', 'span', 'go', 'Link label', true)));
  });

  reg('newsletter', function (p) {
    return h('div', useBlockProps({ className: 'news' }),
      h('div', null, RT(p, 'eyebrow', 'span', 'eyebrow', 'Eyebrow', true), RT(p, 'title', 'h2', null, 'Title'), RT(p, 'text', 'p', null, 'Text'), RT(p, 'smallprint', 'small', null, 'Small print', true)),
      h('div', { className: 'nform' },
        h('div', { className: 'seg' }, h('button', { type: 'button', 'aria-pressed': 'true' }, 'Email'), h('button', { type: 'button', 'aria-pressed': 'false' }, 'WhatsApp')),
        h('div', { className: 'nrow' }, h('input', { type: 'email', placeholder: 'you@example.com', disabled: true }), RT(p, 'buttonLabel', 'span', 'btn btn-dark', 'Button', true)),
        h('div', { className: 'consent' }, h('input', { type: 'checkbox', disabled: true }), RT(p, 'consent', 'span', null, 'Consent text'))));
  });

  ssrBlock('contact-form', 'Contact form', p => [F.area(p, 'topics', 'Topics', 'Comma separated. Leave empty to hide the "About" menu.'), F.text(p, 'buttonLabel', 'Button text'), F.toggle(p, 'showPhone', 'Ask for a phone number'), F.text(p, 'codeLabel', 'Extra field (optional)', 'e.g. "Gift card code". Leave empty for none.'),
    F.text(p, 'topicsLabel', 'Name of the topics menu'), F.toggle(p, 'showEvent', 'Ask for a date and number of people'), F.text(p, 'request', 'Note for the studio (optional)', 'Not shown to visitors. Added to each message as "Request".')], 'Messages arrive under Messages in the admin and by email (Site settings → Contact form).');
  ssrBlock('gift-builder', 'Gift card builder', p => [
    F.text(p, 'eyebrow', 'Small line above the title'), F.text(p, 'title', 'Title', 'Put <em> and </em> around a word for italics.'), F.area(p, 'text', 'Intro text'),
    F.text(p, 'amounts', 'Amounts (€)', 'Comma separated, e.g. 50, 100, 150'), F.text(p, 'btnLabel', 'Button text'), F.area(p, 'note', 'Small print under the button'),
    h('hr', { key: 'offer-hr' }), h('p', { key: 'offer-h', style: { fontWeight: 600, margin: '0 0 8px' } }, 'Offer note under the amounts'),
    F.area(p, 'offerText', 'Text', 'Shown in colour under the amounts. Write {pay} where the price after the discount goes, e.g. A 30% discount coupon will be applied automatically at checkout. You will pay {pay}. Leave empty for no note.'),
    F.area(p, 'offerTextEs', 'The same text in Spanish', 'For visitors on the Spanish site. Empty = they see the English text.'),
    h(TextControl, { key: 'offerPct', type: 'number', min: 0, max: 95, label: 'Discount (%)', help: 'Used for {pay}: with 30, a €50 card shows €35.', value: p.attributes.offerPct || '', onChange: upd(p, 'offerPct') }),
    h(TextControl, { key: 'offerEnd', type: 'datetime-local', label: 'Offer ends', help: 'Madrid time. The note disappears by itself after this moment. Leave empty to keep it until you delete the text.', value: p.attributes.offerEnd || '', onChange: upd(p, 'offerEnd') }),
    offerColour(p, 'offerColor', 'Text colour', 'No colour chosen = dark red.'),
    offerColour(p, 'offerBg', 'Background colour', 'No colour chosen = light cream.'),
    h('hr', { key: 'offer-hr2' }),
    F.area(p, 'points', 'Good to know, under the card', 'One per line: title | text')], 'Rituals and prices come from Rituals automatically. Requests arrive under Messages. With a Gift Up ID (Site settings → Contact form & gift cards) visitors choose an amount and pay online instead.');
  reg('packs', function (p) {
    const a = p.attributes, plans = a.layout === 'plans';
    const ip = useInnerBlocksProps({ className: plans ? 'plans-list zv-plans-edit' : 'packs' + (a.layout === 'rows' ? ' rows' : '') }, {
      allowedBlocks: ['zv/pack'], template: [['zv/pack'], ['zv/pack'], ['zv/pack']],
      renderAppender: () => h(InnerBlocks.ButtonBlockAppender),
    });
    return h(Fragment, null,
      Side('Pricing cards',
        F.select(p, 'layout', 'Look', [['cards', 'Cards side by side'], ['rows', 'One row per card (compact)'], ['plans', 'One photo card with a switch (membership)']]),
        plans ? F.note('Each card is one choice in the switch. Its switch label and photo are set on the card itself (click a card, then look here).') : null),
      h('div', useBlockProps({ className: plans ? 'plans-body zv-plans-head' : '' }),
        plans ? h(Fragment, null, RT(p, 'eyebrow', 'span', 'eyebrow', 'Small line, e.g. Membership', true), RT(p, 'title', 'h2', null, 'Heading'), RT(p, 'text', 'p', 'lead', 'Short intro')) : null,
        h('div', ip)));
  }, true);
  reg('pack', function (p) {
    const a = p.attributes;
    const items = (a.items || '').split('\n').filter(s => s.trim());
    return h(Fragment, null,
      Side('Pricing card',
        F.area(p, 'items', 'What is included', 'One line each'),
        F.text(p, 'tab', 'Switch label (membership card only)', 'e.g. "Just me". Empty = the name.'),
        F.img(p, 'image', 'Photo (membership card only)'),
        a.image ? F.text(p, 'alt', 'Describe the photo') : null,
        F.text(p, 'btnUrl', 'Button link', 'Empty = WhatsApp message with the card name'),
        F.toggle(p, 'featured', 'Highlight this card')),
      h('div', useBlockProps({ className: 'pack' + (a.featured ? ' featured' : '') }),
        RT(p, 'save', 'span', 'pack-save', 'Badge, e.g. Save 20% (optional)', true),
        RT(p, 'kicker', 'span', 'k', 'Name, e.g. Zen Starter', true),
        RT(p, 'title', 'h3', null, 'Title, e.g. 5 sessions', true),
        h('div', { className: 'pack-price' }, RT(p, 'price', 'b', null, '€240', true), RT(p, 'was', 's', null, 'old price (optional)', true)),
        items.length ? h('ul', null, items.map((t, i) => h('li', { key: i }, Icon('check'), h('span', null, t)))) : F.note('Add what is included in the panel on the right →'),
        RT(p, 'btnLabel', 'span', 'btn ' + (a.featured ? 'btn-sand' : 'btn-dark'), 'Button', true),
        RT(p, 'note', 'small', null, 'Small print (optional)', true)));
  });
  // Packs are edited under Packs in wp-admin.
  const PacksLink = () => h('div', { className: 'zv-jobs-link' },
    h('span', null, 'To change a price, or to add, hide or delete a pack, use Offers in the left menu.'),
    h('a', { className: 'components-button is-primary', href: E.packsUrl }, 'Open Offers'));
  reg('ritual-packs', function () {
    return h(Fragment, null,
      Side('Packs', F.note('The packs are changed under Offers in the left menu.'), h('p', null, h('a', { className: 'components-button is-primary', href: E.packsUrl }, 'Open Offers'))),
      h('div', useBlockProps(), PacksLink(), h(SSR, { block: 'zv/ritual-packs', attributes: {} })));
  });
  // Jobs are edited under Jobs in wp-admin; the page shows a preview and a button to go there.
  const JobsLink = () => h('div', { className: 'zv-jobs-link' },
    h('span', null, 'To add, change or remove jobs, or to say you are not hiring, use the Jobs page in the left menu.'),
    h('a', { className: 'components-button is-primary', href: E.jobsUrl }, 'Open Jobs'));
  reg('jobs', function (p) {
    return h(Fragment, null,
      Side('Job openings', F.note('The jobs, the "not hiring" notice and the requirements line are changed under Jobs in the left menu.'), h('p', null, h('a', { className: 'components-button is-primary', href: E.jobsUrl }, 'Open Jobs'))),
      h('div', useBlockProps(), JobsLink(), h(SSR, { block: 'zv/jobs', attributes: {} })));
  }, true);
  reg('job', function (p) {
    return h('div', useBlockProps(), F.note('Old job box: jobs are now changed under Jobs in the left menu.'));
  });
  ssrBlock('job-form', 'Job application form', p => [F.text(p, 'buttonLabel', 'Button text'), F.note('The list of roles and the required tick box come from Jobs in the left menu.')], 'Applications (with CV) arrive under Messages and by email.');
  ssrBlock('referral-form', 'Refer a friend form', p => [F.text(p, 'buttonLabel', 'Button text'), F.text(p, 'termsLabel', 'Terms link text', 'Leave empty to hide the link.'), F.text(p, 'termsUrl', 'Terms page address', 'Empty = the "Refer a Friend: Terms & Conditions" page.')], 'Referrals arrive under Messages and by email.');
  ssrBlock('directions', 'Directions & maps', p => [F.area(p, 'transport', 'How to get here', 'One per line, e.g. "Metro: Sol (lines 1, 2 and 3)"')], 'The address and map links come from Site settings.');
  container('route', 'route', 'zv/route-step', 4);
  reg('route-step', function (p) {
    const a = p.attributes;
    return h(Fragment, null,
      Side('Route step', F.img(p, 'image', 'Photo of this spot'), F.select(p, 'icon', 'Icon (shown until there is a photo)', ICONS)),
      h('li', useBlockProps({ className: 'route-step' }),
        h('div', { className: 'route-img' }, a.image ? h('img', { src: a.image, alt: '' }) : h('span', { className: 'route-ph' }, Icon(a.icon)), RT(p, 'time', 'span', 'route-time', 'time', true)),
        h('div', { className: 'route-body' }, RT(p, 'title', 'h3', null, 'Step title', true), RT(p, 'text', 'p', null, 'What to do'))));
  });
  ssrBlock('body-map', 'Body map', p => [F.text(p, 'prompt', 'Text above the figure'), F.num(p, 'count', 'How many rituals to show', 2, 8)], 'Which rituals appear for each area is set in each ritual: Ritual details → "Where it helps". The list shown before an area is chosen is set under Rituals → Most booked.');
  ssrBlock('events', 'Upcoming events', p => [F.num(p, 'count', 'How many events', 1, 9), F.area(p, 'empty', 'Text when nothing is planned')], 'Shows the next events from Events in the admin. Past events disappear by themselves.');
  ssrBlock('journal', 'Latest journal posts', p => [F.num(p, 'count', 'How many posts', 1, 9)], 'Shows your latest Posts with their featured image.');

  reg('page-head', function (p) {
    const a = p.attributes;
    const links = (a.links || '').split('\n').map(l => l.split('|')[0].trim()).filter(Boolean);
    const name = wp.data.useSelect(sel => (sel('core/editor') && sel('core/editor').getEditedPostAttribute('title')) || '', []);
    return h(Fragment, null,
      Side('Page title and shortcuts', F.area(p, 'links', 'Shortcuts', 'One per line: label | link, e.g. "Packs | #packs". The part after # is the "Anchor" of a section.'), F.note('Leave the title empty to use the page name.')),
      h('div', useBlockProps({ className: 'page-head zv-page-head' }),
        h('div', null, RT(p, 'title', 'h1', null, name || 'Page title', true), RT(p, 'text', 'p', 'lead', 'A short line under the title')),
        links.length ? h('div', { className: 'jump' }, links.map((l, i) => h('a', { key: i }, l))) : null));
  });

  reg('split', function () {
    const ip = useInnerBlocksProps(useBlockProps({ className: 'fv' }), {
      allowedBlocks: ['zv/faq', 'zv/visit', 'zv/contact-form', 'zv/callout'], template: [['zv/faq', { eyebrow: 'FAQ', title: 'Good to know' }, [['zv/faq-item'], ['zv/faq-item']]], ['zv/visit']],
    });
    return h('div', ip);
  }, true);

  reg('faq', function (p) {
    const a = p.attributes, bp = useBlockProps({ className: 'faq' + (a.layout === 'side' ? ' side' : '') });
    const ip = useInnerBlocksProps({ className: 'zv-faq-items' }, {
      allowedBlocks: ['zv/faq-item'], template: [['zv/faq-item'], ['zv/faq-item']],
      renderAppender: () => h(InnerBlocks.ButtonBlockAppender),
    });
    return h(Fragment, null, Side('FAQ', F.select(p, 'layout', 'Title', [['stack', 'Above the questions'], ['side', 'Beside the questions']])),
      h('div', bp,
        (a.eyebrow || a.title || p.isSelected) && h(a.layout === 'side' ? 'div' : Fragment, null, RT(p, 'eyebrow', 'span', 'eyebrow', 'Eyebrow (optional)', true), RT(p, 'title', 'h2', null, 'Title (optional)'), a.layout === 'side' ? RT(p, 'text', 'p', 'lead', 'Short text (optional)') : null),
        h('div', ip)));
  }, true);
  reg('faq-item', function (p) {
    return h(Fragment, null, Side('Question', F.toggle(p, 'open', 'Open by default')),
      h('div', useBlockProps({ className: 'zv-faq-item' }), RT(p, 'question', 'div', 'q', 'Question', true), RT(p, 'answer', 'p', null, 'Answer')));
  });

  ssrBlock('visit', 'Visit us', p => [
    F.text(p, 'eyebrow', 'Eyebrow'), F.text(p, 'title', 'Title'),
    F.select(p, 'layout', 'Layout', [['card', 'Card (for two columns)'], ['wide', 'Wide']]),
    F.text(p, 'bookLabel', 'Book button'), F.text(p, 'bookUrl', 'Book link', 'Empty = rituals page'), F.text(p, 'waLabel', 'WhatsApp button'),
    F.toggle(p, 'showMap', 'Show the map'),
    F.img(p, 'image', 'Photo (shown in place of the map)'), F.text(p, 'alt', 'Photo description', 'For Google and screen readers.'),
  ], 'Address, phone, email, WhatsApp and opening hours are edited once in Site settings.');

  reg('foot-map', function (p) {
    const zones = [1, 2, 3, 4].map(i => h('li', { key: i }, h('button', { type: 'button', 'aria-pressed': i === 1 ? 'true' : 'false' },
      h('span', { className: 'n' }, i), h('span', null, RT(p, 'z' + i + 't', 'b', null, 'Zone', true), RT(p, 'z' + i + 'd', 'small', null, 'Description', true)))));
    return h('div', useBlockProps({ className: 'map-grid' }),
      h('div', null, RT(p, 'eyebrow', 'span', 'eyebrow', 'Eyebrow', true), RT(p, 'title', 'h2', null, 'Title'), RT(p, 'text', 'p', 'lead', 'Text'), h('ul', { className: 'zones' }, zones)),
      h('div', { className: 'foot-wrap', dangerouslySetInnerHTML: { __html: E.footSvg || '' } }));
  });

  container('benefits', 'benefits', 'zv/benefit', 4);
  reg('benefit', function (p) {
    return h(Fragment, null, Side('Benefit', F.select(p, 'icon', 'Icon', ICONS)),
      h('div', useBlockProps({ className: 'benefit' }), Icon(p.attributes.icon), RT(p, 'title', 'b', null, 'Benefit', true), RT(p, 'text', 'p', null, 'Short explanation')));
  });

  reg('compare', function (p) {
    const a = p.attributes;
    const list = s => h('ul', null, (s || '').split('\n').filter(x => x.trim()).map((x, i) => h('li', { key: i }, x)));
    return h(Fragment, null,
      Side('Comparison', F.area(p, 'leftItems', 'Left list', 'One item per line'), F.area(p, 'rightItems', 'Right list (dark card)', 'One item per line')),
      h('div', useBlockProps({ className: 'compare' }),
        h('div', { className: 'cmp' }, RT(p, 'leftTitle', 'h3', null, 'Title', true), RT(p, 'leftText', 'p', 'sub', 'Subtitle', true), list(a.leftItems)),
        h('div', { className: 'cmp us' }, RT(p, 'rightTitle', 'h3', null, 'Title', true), RT(p, 'rightText', 'p', 'sub', 'Subtitle', true), list(a.rightItems))));
  });

  reg('prose', function (p) {
    const a = p.attributes;
    const ip = useInnerBlocksProps({ className: 'prose' }, { allowedBlocks: ['core/paragraph'], template: [['core/paragraph', { placeholder: 'Write a paragraph…' }]] });
    const items = (a.items || '').split('\n').filter(x => x.trim());
    return h(Fragment, null,
      Side('Text and list', F.area(p, 'items', 'List', 'One item per line. Empty = no list.'), F.area(p, 'note', 'Small note at the end', 'Optional, e.g. the health note.')),
      h('div', useBlockProps({ className: 'prose-block' }),
        h('div', ip),
        items.length ? h('ul', { className: 'ticks' }, items.map((x, i) => h('li', { key: i }, x))) : null,
        a.note ? h('p', { className: 'note' }, a.note) : null,
        h('p', { className: 'zv-hint' }, 'Edit the list and the note in the sidebar.')));
  }, true);

  reg('story', function (p) {
    const ip = useInnerBlocksProps({ className: 'prose' }, { allowedBlocks: ['core/paragraph'], template: [['core/paragraph', { placeholder: 'Write the story…' }]] });
    return h('div', useBlockProps({ className: 'story' }),
      h('div', null, RT(p, 'eyebrow', 'span', 'eyebrow', 'Eyebrow', true), RT(p, 'title', 'h2', null, 'Title'), RT(p, 'quote', 'blockquote', 'quote', 'Pull quote (optional)')),
      h('div', null, h('div', ip), h('p', { className: 'zv-hint' }, 'Visitors see the first two paragraphs, then "Read more".')));
  }, true);

  /* Booking widget: the live widget only runs on the website, so the editor shows a placeholder. */
  reg('booking-widget', function (p) {
    const W = window.ZV_WIDGET || { services: [], programs: [] };
    const a = p.attributes;
    const svc = W.services.length
      ? F.select(p, 'service', 'Open on one service', [['', 'No: show the full menu']].concat(W.services))
      : F.text(p, 'service', 'Open on one service', 'Service name in the booking system, e.g. deluxe-reflexology-60. Empty = full menu.');
    const cat = W.programs.length
      ? F.select(p, 'category', 'Only one category', [['', 'All categories']].concat(W.programs))
      : F.text(p, 'category', 'Only one category', 'Category number, e.g. 2. Empty = all.');
    const what = a.service ? 'Opens on: ' + ((W.services.find(x => x[0] === a.service) || [0, a.service])[1])
      : a.category ? 'Shows one category: ' + ((W.programs.find(x => x[0] === a.category) || [0, a.category])[1])
      : 'Shows the full menu';
    return h(Fragment, null,
      Side('Booking widget', F.note('Live booking from the ZenVida booking system: free times, client details and the card deposit. It appears on the website, not in the editor.'), svc, cat,
        F.toggle(p, 'group', 'Start with a group booking (2 to 6 guests)'), F.toggle(p, 'welcome', 'Start with the welcome screen')),
      h('div', useBlockProps({ className: 'zvw-page' }), h('div', { className: 'wrap' },
        h('header', { className: 'zvw-head' },
          RT(p, 'eyebrow', 'span', 'eyebrow', 'Eyebrow (optional)', true),
          RT(p, 'title', 'h1', null, 'Title (optional)'),
          RT(p, 'text', 'p', null, 'Intro text (optional)', true)),
        h('div', { className: 'zvw-frame zvw-placeholder' },
          h('b', null, 'ZenVida booking widget'),
          h('span', null, what + (a.group ? ' · group booking' : '') + (a.welcome ? ' · welcome screen' : '')),
          W.on ? null : h('em', null, 'Online booking is switched off in Site settings: visitors see a WhatsApp button.')))));
  });

  /* ---------- Siesta Club (inc/siesta.php). Lists: one item per line, fields separated with "|". ---------- */
  const PLACES = 'Places left: the Siesta Club plans block on this page, under "Founding places left".';
  const PLACES_F = p => [
    F.text(p, 'placesLeft', 'Founding places left', 'Shown on this page ("12 of 40 founding places remain"). Change it when a place is sold, then press Save. Empty = "Only 40 founding places", without a count.'),
    F.text(p, 'placesTotal', 'Founding places in total', 'Usually 40.'),
  ];
  ssrBlock('club-hero', 'Siesta Club hero', p => [
    F.text(p, 'eyebrow', 'Eyebrow'), F.area(p, 'title', 'Title', 'Use <em>…</em> for the light-coloured words.'), F.area(p, 'text', 'Text'),
    F.img(p, 'image', 'Photo'), F.text(p, 'badge', 'Label on the photo'), F.text(p, 'placesNote', 'Next to the places count'),
    F.text(p, 'btn1Label', 'Button 1'), F.text(p, 'btn1Url', 'Button 1 link'), F.text(p, 'btn2Label', 'Button 2'), F.text(p, 'btn2Url', 'Button 2 link'),
    F.text(p, 'cardNo', 'Number on the member card'),
    F.text(p, 'barText', 'Phone bottom bar: small text', 'Empty = "From €… a month", the lowest monthly price of the plans.'), F.text(p, 'barLabel', 'Phone bottom bar: button'),
  ], PLACES);
  ssrBlock('club-facts', 'Siesta Club facts', p => [F.area(p, 'items', 'Facts', 'One per line: number | text')]);
  ssrBlock('club-plans', 'Siesta Club plans', p => [
    ...PLACES_F(p),
    F.text(p, 'discount', 'Discount when paid in full (%)'),
    F.text(p, 'p1Name', 'Plan 1 name'), F.text(p, 'p1Tag', 'Plan 1 label'), F.text(p, 'p1Lead', 'Plan 1 one-liner'),
    F.text(p, 'p1Price6', 'Plan 1 price, 6 months (€, numbers only)'), F.text(p, 'p1Price12', 'Plan 1 price, 12 months (€, numbers only)'),
    F.area(p, 'p1Items', 'Plan 1 includes', 'One per line'), F.text(p, 'p1Btn', 'Plan 1 button'),
    F.text(p, 'p2Name', 'Plan 2 name'), F.text(p, 'p2Tag', 'Plan 2 label'), F.text(p, 'p2Lead', 'Plan 2 one-liner'),
    F.text(p, 'p2Price6', 'Plan 2 price, 6 months (€, numbers only)'), F.text(p, 'p2Price12', 'Plan 2 price, 12 months (€, numbers only)'),
    F.area(p, 'p2Items', 'Plan 2 includes', 'One per line'), F.text(p, 'p2Btn', 'Plan 2 button'),
    F.area(p, 'note', 'Small print'),
  ], 'The monthly price, the paid-in-full price and the join calculator are worked out from these prices.');
  ssrBlock('club-fit', 'Which is right for you', p => [F.area(p, 'items', 'Cards', 'One per line: quote | plan | text | link label | link')]);
  ssrBlock('club-table', 'Benefits table', p => [
    F.text(p, 'head', 'Column titles', 'benefit | plan 1 | plan 2'),
    F.area(p, 'rows', 'Rows', 'One per line: benefit | plan 1 | plan 2. Write yes for a tick, no for a dash.'),
    F.area(p, 'note', 'Small print'), F.img(p, 'image', 'Photo beside the table (optional)'),
  ]);
  ssrBlock('club-perks', 'Founding Member perks', p => [
    F.area(p, 'items', 'Perks', 'One per line: icon | title | text. Icons: tag, pause, gift, sliders, sparkle, ticket, heart, star.'),
    F.toggle(p, 'showCard', 'Show the member card'), F.text(p, 'cardNo', 'Number on the member card'),
  ]);
  ssrBlock('club-rules', 'How it works', p => [F.area(p, 'items', 'Rules', 'One per line: title | text'), F.area(p, 'note', 'Small print')]);
  ssrBlock('club-pay', 'Payment and dates', p => [
    F.text(p, 'payTitle', 'Payment title'), F.area(p, 'payItems', 'Payment options', 'One per line: title | text | badge (optional)'), F.area(p, 'payNote', 'Payment small print'),
    F.text(p, 'datesTitle', 'Dates title'), F.area(p, 'dates', 'Dates', 'One per line: date | text | past, now or next'), F.text(p, 'nowLabel', 'Label on the current date'),
    F.img(p, 'image', 'Photo above the dates'),
  ]);
  ssrBlock('club-join', 'Siesta Club join', p => [
    F.area(p, 'title', 'Title', 'Use <em>…</em> for the light-coloured words.'), F.area(p, 'text', 'Text'),
    F.text(p, 'two', 'Two payments (%)', 'e.g. 40, 60'), F.text(p, 'three', 'Three payments (%)', 'e.g. 40, 30, 30'),
    F.text(p, 'twoLimit', 'Note for two payments'), F.text(p, 'threeLimit', 'Note for three payments'),
    F.text(p, 'btnLabel', 'Button'), F.text(p, 'fine', 'Under the button'), F.area(p, 'legal', 'Small print'),
    F.text(p, 'termsLabel', 'Terms link text'), F.text(p, 'termsUrl', 'Terms link'),
  ], 'Prices come from the Siesta Club plans block on this page. WhatsApp, email and address come from Site settings. ' + PLACES);

  /* ---------- Siesta Club, editorial layout (inc/siesta-editorial.php) ---------- */
  const EM = 'Use <em>…</em> for the italic words.';
  ssrBlock('club-cover', 'Siesta Club cover', p => [
    F.img(p, 'image', 'Photo (full width)'), F.area(p, 'title', 'Title', EM), F.area(p, 'info', 'Small text on the right', 'One line per line'),
    F.text(p, 'linkLabel', 'Link'), F.text(p, 'linkUrl', 'Link address'),
  ]);
  ssrBlock('club-intro', 'Statement', p => [F.text(p, 'label', 'Small label'), F.area(p, 'statement', 'Statement (large)'), F.area(p, 'text', 'Text')]);
  ssrBlock('club-plan', 'Membership', p => [
    F.text(p, 'chapter', 'Chapter number', 'e.g. I. Empty = none.'), F.text(p, 'name', 'Name'), F.text(p, 'tagline', 'Italic line'), F.area(p, 'text', 'Text'),
    F.text(p, 'price6', 'Price, 6 months (€, numbers only)'), F.text(p, 'label6', 'Label for 6 months'),
    F.text(p, 'price12', 'Price, 12 months (€, numbers only)'), F.text(p, 'label12', 'Label for 12 months'),
    F.text(p, 'note', 'Small print'), F.text(p, 'btnLabel', 'Link'),
    F.img(p, 'image', 'Photo'), F.select(p, 'side', 'Photo on the', [['left', 'Left'], ['right', 'Right']]), F.toggle(p, 'dark', 'Dark background'),
  ], 'The Reserve block at the bottom of the page uses these prices.');
  ssrBlock('club-details', 'Details table', p => [
    F.text(p, 'chapter', 'Chapter number'), F.text(p, 'title', 'Title'), F.text(p, 'head', 'Column titles', 'plan 1 | plan 2'),
    F.area(p, 'rows', 'Rows', 'One per line: benefit | plan 1 | plan 2'), F.area(p, 'note', 'Small print'),
  ]);
  ssrBlock('club-pause', 'Full-width photo', p => [F.img(p, 'image', 'Photo'), F.text(p, 'caption', 'Caption')]);
  ssrBlock('club-forty', 'The first forty', p => [
    ...PLACES_F(p),
    F.text(p, 'chapter', 'Chapter number'), F.text(p, 'lead', 'Italic line'), F.area(p, 'items', 'Perks', 'One per line: title | text'),
  ], 'The large number is "Founding places in total". "Founding places left" is the count shown next to the form at the bottom of the page.');
  ssrBlock('club-terms', 'Terms, briefly', p => [F.text(p, 'chapter', 'Chapter number'), F.text(p, 'title', 'Title'), F.area(p, 'items', 'Terms', 'One per line: bold start | rest of the sentence')]);
  ssrBlock('club-reserve', 'Reserve a place', p => [
    F.text(p, 'chapter', 'Chapter number'), F.area(p, 'title', 'Title'), F.img(p, 'image', 'Photo'),
    F.text(p, 'discount', 'Discount when paid at once (%)'), F.text(p, 'two', 'Two payments (%)', 'e.g. 40, 60'), F.text(p, 'three', 'Three payments (%)', 'e.g. 40, 30, 30'),
    F.text(p, 'twoLimit', 'Note for two payments'), F.text(p, 'threeLimit', 'Note for three payments'),
    F.text(p, 'btnLabel', 'Button'), F.text(p, 'fine', 'Under the button'), F.text(p, 'termsLabel', 'Terms link text'), F.text(p, 'termsUrl', 'Terms link'),
  ], 'Memberships and prices come from the Membership blocks on this page. Places left: the block "The first forty" on this page.');

  /* ---------- Space Rental (inc/space.php) ---------- */
  ssrBlock('facts', 'Facts bar', p => [F.area(p, 'items', 'Facts', 'One per line: large text | small text')]);
  reg('lede', function (p) {
    return h('div', useBlockProps({ className: 'lede' }), RT(p, 'title', 'h2', null, 'Title'),
      h('div', null, RT(p, 'text', 'p', 'lead', 'Text'), RT(p, 'text2', 'p', 'lead', 'Second paragraph (optional)')));
  });
  container('uses', 'uses', 'zv/use', 2);
  reg('use', function (p) {
    const a = p.attributes, shots = [1, 2, 3].filter(i => a['photo' + i]);
    return h(Fragment, null,
      Side('Photos', F.select(p, 'side', 'Photos on the', [['right', 'Right'], ['left', 'Left']]),
        ...[1, 2, 3].flatMap(i => [F.img(p, 'photo' + i, 'Photo ' + i), F.text(p, 'label' + i, 'Label on photo ' + i)])),
      h('article', useBlockProps({ className: 'use' + (a.side === 'left' ? ' flip' : '') }),
        h('div', { className: 'use-text' }, RT(p, 'title', 'h3', null, 'Title', true), RT(p, 'text', 'p', null, 'Text')),
        shots.length
          ? h('div', { className: 'use-photos n' + shots.length }, shots.map(i => h('figure', { key: i }, Img(p, 'photo' + i), a['label' + i] ? h('figcaption', null, a['label' + i]) : null)))
          : h('p', { className: 'zv-hint' }, 'Choose up to three photos in the panel on the right.')));
  });
  ssrBlock('quote', 'Quote request', p => [
    F.text(p, 'title', 'Title'), F.area(p, 'text', 'Text'), F.text(p, 'waLabel', 'WhatsApp button'),
    F.area(p, 'topics', 'Types of event', 'Comma separated'), F.text(p, 'buttonLabel', 'Form button'),
    F.text(p, 'request', 'Note for the studio', 'Not shown to visitors. Added to each message as "Request".'),
  ], 'Address, phone, email and WhatsApp come from Site settings. Requests arrive under Messages.');

  /* ---------- Photo carousel (inc/gift-page.php) ---------- */
  reg('photos', function (p) {
    const ip = useInnerBlocksProps({ className: 'shots-list' }, { allowedBlocks: ['zv/photo'], orientation: 'horizontal', renderAppender: false });
    const add = ms => wp.data.dispatch('core/block-editor').insertBlocks(
      ms.map(m => wp.blocks.createBlock('zv/photo', { photo: m.url, alt: m.alt || '' })), undefined, p.clientId);
    return h(Fragment, null,
      Side('Photo carousel', F.note('Click a photo to change it. Select a photo and use the arrows in its toolbar to move it, or the menu (⋮) to delete it.')),
      h('div', useBlockProps({ className: 'shots' }),
        h('div', { className: 'shots-head' }, h('div', null, RT(p, 'title', 'h2', null, 'Title (optional)'), RT(p, 'text', 'p', 'lead', 'Text (optional)')),
          h(MediaUploadCheck, null, h(MediaUpload, { onSelect: add, allowedTypes: ['image'], multiple: true, render: ({ open }) => h(Button, { variant: 'secondary', onClick: open }, 'Add photos') }))),
        h('div', ip)));
  }, true);
  reg('photo', function (p) {
    return h(Fragment, null,
      Side('Photo', F.img(p, 'photo', 'Photo'), F.text(p, 'alt', 'Description', 'For Google and screen readers. Used when the photo has no description in the media library.')),
      h('div', useBlockProps({ className: 'shot' }), Img(p, 'photo')));
  });

  /* ---------- Press (inc/press.php) ---------- */
  const Mark = () => h('img', { className: 'iso-mark', src: E.isotype, alt: '' });
  const ALT = 'For Google and screen readers. Used when the photo has no description in the media library.';
  reg('press-hero', function (p) {
    return h(Fragment, null,
      Side('Title and photo', F.img(p, 'image', 'Photo'), F.text(p, 'alt', 'Photo description', ALT)),
      h('section', useBlockProps({ className: 'press-hero' + (p.attributes.image ? '' : ' no-photo') }),
        h('div', { className: 'press-intro' }, h('div', { className: 'wrap' }, Mark(), RT(p, 'title', 'h1', null, 'Title'), RT(p, 'text', 'p', 'lead', 'Intro text'))),
        h('div', { className: 'wrap' }, h('div', { className: p.attributes.image ? 'press-photo' : '' }, Img(p, 'image')))));
  });
  ssrBlock('press', 'Press articles', p => [
    F.select(p, 'big', 'Large cards', [['2', 'The newest 2'], ['4', 'The newest 4'], ['6', 'The newest 6']]),
    F.text(p, 'linkLabel', 'Link text'), F.text(p, 'moreTitle', 'Title above the other articles'), F.text(p, 'empty', 'Text when there are no articles'),
  ], 'Articles are added under Press in the menu on the left. They appear here by themselves, newest first.');
  ssrBlock('press-logos', 'Press logos', p => [
    F.text(p, 'title', 'Title'), F.text(p, 'text', 'Text'), F.text(p, 'linkLabel', 'Link text', 'Goes to the Press page'),
  ], 'The logos come from the articles under Press in the menu on the left: each newspaper once, at most six.');
  reg('press-quote', function (p) {
    return h('figure', useBlockProps({ className: 'press-quote' }), h('div', { className: 'wrap' }, Mark(),
      h('blockquote', null, RT(p, 'text', 'p', null, 'One sentence from an article', true)), RT(p, 'source', 'figcaption', null, 'Newspaper', true)));
  });
  reg('invite', function (p) {
    return h(Fragment, null,
      Side('Invitation', F.img(p, 'image', 'Photo'), F.text(p, 'alt', 'Photo description', ALT),
        F.text(p, 'btn1Url', 'Button 1 link', 'Empty = the same as "Book now" in the header'), F.text(p, 'btn2Url', 'Button 2 link', 'Empty = rituals page')),
      h('div', useBlockProps({ className: 'invite' }), h('div', { className: 'invite-photo' }, Img(p, 'image')),
        h('div', null, RT(p, 'title', 'h2', null, 'Title'), RT(p, 'text', 'p', 'lead', 'Text'),
          h('div', { className: 'invite-btns' }, RT(p, 'btn1Label', 'span', 'btn btn-dark', 'Button', true), RT(p, 'btn2Label', 'span', 'btn btn-ghost', 'Button', true)),
          RT(p, 'note', 'p', 'invite-note', 'Small note (optional)'))));
  });
  /* ---------- About (inc/about.php) ---------- */
  const BRAND = ICONS.filter(i => i[1].indexOf('Brand: ') === 0).map(i => [i[0], i[1].slice(7)]);
  const AICONS = (E.aboutIcons || []).map(i => [i[0], i[1]]);
  const AIcon = name => { const f = (E.aboutIcons || []).find(i => i[0] === name); return h('span', { className: 'ic', dangerouslySetInnerHTML: { __html: f ? f[2] : '' } }); };
  const LINKS = 'A page address, or #space / #visit to jump down this page.';
  reg('about-hero', function (p) {
    const a = p.attributes;
    return h(Fragment, null,
      Side('Title and photo', F.img(p, 'image', 'Photo'), F.text(p, 'alt', 'Photo description', ALT),
        F.text(p, 'btn1Url', 'Button 1 link', LINKS), F.text(p, 'btn2Url', 'Button 2 link', LINKS)),
      h('div', useBlockProps({ className: 'wrap' }), h('section', { className: 'about-hero' },
        h('div', null, RT(p, 'eyebrow', 'span', 'eyebrow', 'Eyebrow', true), RT(p, 'title', 'h1', null, 'Title'), RT(p, 'text', 'p', 'lead', 'Intro text'),
          h('div', { className: 'hero-ctas' }, RT(p, 'btn1Label', 'span', 'btn btn-dark', 'Button', true), RT(p, 'btn2Label', 'span', 'btn btn-ghost', 'Button', true))),
        h('div', { className: 'about-hero-img' }, Img(p, 'image')))));
  });
  reg('statement', function (p) {
    return h('div', useBlockProps({ className: 'statement' }), Mark(), RT(p, 'text', 'p', null, 'One sentence about you'));
  });
  reg('photo-story', function (p) {
    const a = p.attributes;
    return h(Fragment, null,
      Side('Story with photo', F.img(p, 'image', 'Photo'), F.text(p, 'alt', 'Photo description', ALT), F.select(p, 'side', 'Photo on the', [['left', 'Left'], ['right', 'Right']])),
      h('div', useBlockProps({ className: 'photo-story' + (a.side === 'right' ? ' flip' : '') }),
        h('div', { className: 'photo-story-img' }, Img(p, 'image')),
        h('div', null, RT(p, 'eyebrow', 'span', 'eyebrow', 'Eyebrow (optional)', true), RT(p, 'title', 'h2', null, 'Title'), RT(p, 'text', 'p', null, 'Paragraph'), RT(p, 'text2', 'p', null, 'Second paragraph (optional)'))));
  });
  container('brand-cards', 'brand-cards', 'zv/brand-card', 3);
  reg('brand-card', function (p) {
    return h(Fragment, null, Side('Card', F.select(p, 'icon', 'Brand icon', BRAND)),
      h('div', useBlockProps({ className: 'brand-card' }), Icon(p.attributes.icon), RT(p, 'title', 'h3', null, 'Title', true), RT(p, 'text', 'p', null, 'Short text')));
  });
  reg('space-list', function (p) {
    const ip = useInnerBlocksProps({ className: 'space-points' }, { allowedBlocks: ['zv/space-point'], template: [['zv/space-point'], ['zv/space-point'], ['zv/space-point']], renderAppender: () => h(InnerBlocks.ButtonBlockAppender) });
    const fig = k => p.attributes[k] ? h('figure', null, Img(p, k)) : null;
    return h(Fragment, null,
      Side('Photos', F.img(p, 'photo1', 'Large photo'), F.text(p, 'alt1', 'Description', ALT), F.img(p, 'photo2', 'Small photo 1'), F.text(p, 'alt2', 'Description', ALT), F.img(p, 'photo3', 'Small photo 2'), F.text(p, 'alt3', 'Description', ALT)),
      h('div', useBlockProps({ className: 'space-list' }),
        h('div', null, RT(p, 'eyebrow', 'span', 'eyebrow', 'Eyebrow (optional)', true), RT(p, 'title', 'h2', null, 'Title'), h('ul', ip)),
        h('div', { className: 'mosaic' }, fig('photo1'), fig('photo2'), fig('photo3'))));
  }, true);
  reg('space-point', function (p) {
    return h(Fragment, null, Side('Feature', F.select(p, 'icon', 'Icon', AICONS)),
      h('li', useBlockProps(), AIcon(p.attributes.icon), h('span', null, RT(p, 'title', 'b', null, 'Title', true), RT(p, 'text', 'span', null, 'Short text'))));
  });
  reg('cta', function (p) {
    return h(Fragment, null,
      Side('Closing invitation', F.text(p, 'btn1Url', 'Button 1 link', 'Empty = rituals page. Write whatsapp to open a WhatsApp chat.'), F.text(p, 'btn2Url', 'Button 2 link', 'Empty = Gift Cards page. Write whatsapp to open a WhatsApp chat.')),
      h('div', useBlockProps({ className: 'cta' }), RT(p, 'title', 'h2', null, 'Title'), RT(p, 'text', 'p', 'lead', 'Text'),
        h('div', { className: 'hero-ctas' }, RT(p, 'btn1Label', 'span', 'btn btn-dark', 'Button', true), RT(p, 'btn2Label', 'span', 'btn btn-ghost', 'Button', true))));
  });

  /* ---------- Memberships (inc/memberships.php) ---------- */
  const CLUBS = [['barefoot', 'Barefoot'], ['gold', 'Gold'], ['platinum', 'Platinum']];
  const CICONS = E.clubIcons || [];
  const CIcon = name => { const f = CICONS.find(i => i[0] === name); return h('span', { className: 'ic', dangerouslySetInnerHTML: { __html: f ? f[2] : '' } }); };
  reg('mship', function (p) {
    const ip = useInnerBlocksProps({ className: 'mship-list' }, { allowedBlocks: ['zv/mship-card'], template: [['zv/mship-card'], ['zv/mship-card'], ['zv/mship-card']], renderAppender: false });
    return h('section', useBlockProps({ className: 'block mship' }), h('div', { className: 'wrap' },
      h('div', { className: 'mship-head' }, RT(p, 'title', 'h1', null, 'Title'), RT(p, 'text', 'p', 'lead', 'One line under the title')),
      h('div', { className: 'mship-labels' }, RT(p, 'label1', 'p', null, 'Above the first card', true),
        h('p', null, RT(p, 'label2', 'span', null, 'Above the other cards', true), RT(p, 'note', 'span', 'n', 'Small note', true))),
      h('div', ip)));
  }, true);
  reg('mship-card', function (p) {
    const a = p.attributes;
    return h(Fragment, null,
      Side('Membership card', F.area(p, 'items', 'What is included', 'One per line'), F.text(p, 'price', 'Price', 'The amount first, e.g. "€58 / month"'),
        F.select(p, 'look', 'Colour', [['white', 'White'], ['cream', 'Cream'], ['dark', 'Black']]),
        F.select(p, 'club', '"Learn more" shows the benefits of', CLUBS), F.text(p, 'btn1Url', 'Button 1 link', 'Empty = WhatsApp, already asking about this club'),
        F.img(p, 'image', 'Photo'), F.text(p, 'alt', 'Photo description', ALT)),
      h('article', useBlockProps({ className: 'mship-card ' + a.look }),
        h('div', { className: 'mship-card-img' }, Img(p, 'image')),
        h('div', { className: 'mship-card-body' }, RT(p, 'name', 'p', 'k', 'Name, e.g. Barefoot Club', true), RT(p, 'title', 'h2', null, 'Short line'),
          h('p', { className: 'mship-price' }, h('b', null, (a.price || '€').split(' ')[0]), h('span', { className: 'per' }, (a.price || '').split(' ').slice(1).join(' '))),
          RT(p, 'note', 'p', 'mship-note', 'How it is paid', true),
          h('ul', null, (a.items || '').split('\n').filter(s => s.trim()).map((s, i) => h('li', { key: i }, Icon('check'), h('span', null, s)))),
          h('div', { className: 'mship-btns' }, RT(p, 'btn1Label', 'span', 'btn ' + (a.look === 'dark' ? 'btn-light' : 'btn-dark'), 'Button', true), RT(p, 'btn2Label', 'span', 'btn btn-ghost', 'Button', true)))));
  });
  reg('mship-benefits', function (p) {
    const ip = useInnerBlocksProps({ className: 'mship-benefits-list' }, { allowedBlocks: ['zv/mship-benefit'], template: [['zv/mship-benefit'], ['zv/mship-benefit'], ['zv/mship-benefit']], renderAppender: () => h(InnerBlocks.ButtonBlockAppender) });
    return h(Fragment, null, Side('Membership benefits', F.note('Visitors can filter these by club. Click a benefit and choose, on the right, which clubs include it.')),
      h('div', useBlockProps({ className: 'mship-benefits' }), h('div', { className: 'mship-benefits-head' }, h('div', null, RT(p, 'eyebrow', 'span', 'eyebrow', 'Small line (optional)', true), RT(p, 'title', 'h2', null, 'Title'))), h('div', ip)));
  }, true);
  reg('mship-benefit', function (p) {
    return h(Fragment, null,
      Side('Benefit', h('p', { key: 't' }, 'Included in:'), ...CLUBS.map(c => F.toggle(p, c[0], c[1])), F.select(p, 'icon', 'Icon', CICONS.map(i => [i[0], i[1]]))),
      h('div', useBlockProps({ className: 'mship-benefit' }), CIcon(p.attributes.icon), RT(p, 'title', 'h3', null, 'Title', true), RT(p, 'text', 'p', null, 'Short text'),
        h('ul', { className: 'mship-tags' }, CLUBS.filter(c => p.attributes[c[0]]).map(c => h('li', { key: c[0], className: c[0] }, c[1])))));
  });
  ssrBlock('mship-table', 'Compare memberships', p => [
    F.text(p, 'eyebrow', 'Small line above the title'), F.text(p, 'title', 'Title'),
    F.area(p, 'clubs', 'Clubs', 'One per line: Name | short line'),
    F.area(p, 'rows', 'Rows', 'One per line: What | club 1 | club 2 | club 3. Write // for a new line inside a cell, <b> and </b> for bold.'),
    F.text(p, 'btnLabel', 'Button text', 'Opens WhatsApp about that club. Empty = no buttons.')]);
})(window.wp);
