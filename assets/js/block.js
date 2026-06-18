(function (wp) {
  var el = wp.element.createElement;
  var registerBlockType = wp.blocks.registerBlockType;
  var InspectorControls = wp.blockEditor.InspectorControls;
  var PanelBody = wp.components.PanelBody;
  var SelectControl = wp.components.SelectControl;
  var TextControl = wp.components.TextControl;
  var ToggleControl = wp.components.ToggleControl;

  var options = [{ label: '— Select link —', value: '' }].concat(
    (window.SniprAflBlock && SniprAflBlock.links || []).map(function (l) {
      return { label: l.title, value: l.slug };
    })
  );

  registerBlockType('snipr/affiliate-link', {
    title: 'Snipr Link',
    description: 'Branded short link — yoursite.com/go/… synced to snipr.sh',
    icon: 'admin-links',
    category: 'widgets',
    attributes: {
      slug: { type: 'string', default: '' },
      label: { type: 'string', default: '' },
      use: { type: 'string', default: 'wp' },
      newTab: { type: 'boolean', default: false },
    },
    edit: function (props) {
      var a = props.attributes;
      var label = a.label || a.slug || 'Snipr link';
      return el(
        wp.element.Fragment,
        null,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: 'Snipr Link', initialOpen: true },
            el(SelectControl, {
              label: 'Link',
              value: a.slug,
              options: options,
              onChange: function (v) { props.setAttributes({ slug: v }); },
            }),
            el(TextControl, {
              label: 'Link text',
              value: a.label,
              onChange: function (v) { props.setAttributes({ label: v }); },
            }),
            el(SelectControl, {
              label: 'URL to use',
              value: a.use,
              options: [
                { label: 'WordPress (yoursite.com/go/…)', value: 'wp' },
                { label: 'Snipr (snipr.sh)', value: 'snipr' },
              ],
              onChange: function (v) { props.setAttributes({ use: v }); },
            }),
            el(ToggleControl, {
              label: 'Open in new tab',
              checked: a.newTab,
              onChange: function (v) { props.setAttributes({ newTab: v }); },
            })
          )
        ),
        el(
          'a',
          { href: '#', className: 'snipr-afl-block-preview', onClick: function (e) { e.preventDefault(); } },
          '🔗 ',
          label
        )
      );
    },
    save: function () {
      return null;
    },
  });

  registerBlockType('snipr/product-box', {
    title: 'Snipr Product Box',
    description: 'Affiliate or PrettyPay product card with image, price & CTA',
    icon: 'cart',
    category: 'widgets',
    attributes: {
      slug: { type: 'string', default: '' },
      style: { type: 'string', default: 'card' },
      use: { type: 'string', default: 'wp' },
    },
    edit: function (props) {
      var a = props.attributes;
      return el(
        wp.element.Fragment,
        null,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: 'Product box', initialOpen: true },
            el(SelectControl, {
              label: 'Link',
              value: a.slug,
              options: options,
              onChange: function (v) { props.setAttributes({ slug: v }); },
            }),
            el(SelectControl, {
              label: 'Style',
              value: a.style,
              options: [
                { label: 'Card', value: 'card' },
                { label: 'Minimal', value: 'minimal' },
                { label: 'Highlight', value: 'highlight' },
                { label: 'Payment', value: 'payment' },
              ],
              onChange: function (v) { props.setAttributes({ style: v }); },
            }),
            el(SelectControl, {
              label: 'URL to use',
              value: a.use,
              options: [
                { label: 'WordPress', value: 'wp' },
                { label: 'Snipr', value: 'snipr' },
              ],
              onChange: function (v) { props.setAttributes({ use: v }); },
            })
          )
        ),
        el('div', { className: 'snipr-afl-block-preview snipr-afl-box-preview' }, '🛒 Product box: ', a.slug || '—')
      );
    },
    save: function () {
      return null;
    },
  });
})(window.wp);
