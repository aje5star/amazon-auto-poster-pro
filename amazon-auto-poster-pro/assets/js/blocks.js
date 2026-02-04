( function ( blocks, element, components, i18n ) {
  const el = element.createElement;
  const { registerBlockType } = blocks;
  const { InspectorControls } = wp.blockEditor || wp.editor;
  const { PanelBody, RangeControl, TextControl } = components;

  registerBlockType('aapp/best-rated', {
    title: 'AAPP – Best Rated Products',
    icon: 'star-filled',
    category: 'widgets',
    attributes: {
      limit: { type: 'number', default: 6 },
      category: { type: 'string', default: '' },
      title: { type: 'string', default: 'Best Rated Products' },
    },
    edit: function(props){
      const attrs = props.attributes;

      return [
        el(InspectorControls, {},
          el(PanelBody, { title: 'Settings', initialOpen: true },
            el(TextControl, {
              label: 'Title',
              value: attrs.title,
              onChange: (v) => props.setAttributes({ title: v })
            }),
            el(TextControl, {
              label: 'Category Slug (optional)',
              value: attrs.category,
              onChange: (v) => props.setAttributes({ category: v })
            }),
            el(RangeControl, {
              label: 'Limit',
              value: attrs.limit,
              min: 1,
              max: 20,
              onChange: (v) => props.setAttributes({ limit: v })
            }),
          )
        ),
        el('div', { className: props.className },
          el('strong', {}, attrs.title || 'Best Rated Products'),
          el('p', {}, 'This block displays best rated imported products on the frontend.'),
          el('code', {}, '[amazon_best_rated limit="'+attrs.limit+'" category="'+attrs.category+'"]')
        )
      ];
    },
    save: function(){
      return null; // rendered in PHP
    }
  });

} )( window.wp.blocks, window.wp.element, window.wp.components, window.wp.i18n );
