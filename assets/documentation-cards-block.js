( function ( blocks, blockEditor, components, element, data, i18n, serverSideRender ) {
    var registerBlockType = blocks.registerBlockType;
    var InspectorControls = blockEditor.InspectorControls;
    var PanelBody = components.PanelBody;
    var RangeControl = components.RangeControl;
    var SelectControl = components.SelectControl;
    var ToggleControl = components.ToggleControl;
    var Placeholder = components.Placeholder;
    var Spinner = components.Spinner;
    var Fragment = element.Fragment;
    var createElement = element.createElement;
    var useSelect = data.useSelect;
    var __ = i18n.__;
    var ServerSideRender = serverSideRender;

    registerBlockType( 'bluebird/documentation-cards', {
        title: __( 'Documentation Cards', 'blue-bird-media-member-market' ),
        icon: 'media-document',
        category: 'widgets',
        attributes: {
            count: {
                type: 'number',
                default: 4
            },
            columns: {
                type: 'number',
                default: 2
            },
            categorySlug: {
                type: 'string',
                default: ''
            },
            enablePagination: {
                type: 'boolean',
                default: true
            },
            backgroundColor: {
                type: 'string',
                default: ''
            },
            style: {
                type: 'object'
            }
        },
        supports: {
            color: {
                background: true,
                text: false
            }
        },
        edit: function ( props ) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;
            var categoryTerms = useSelect(
                function ( select ) {
                    return select( 'core' ).getEntityRecords( 'taxonomy', 'project_doc_category', {
                        per_page: 100,
                        hide_empty: false,
                        orderby: 'name',
                        order: 'asc'
                    } );
                },
                []
            );

            var categoryOptions = [
                {
                    label: __( 'All documentation categories', 'blue-bird-media-member-market' ),
                    value: ''
                }
            ];

            if ( Array.isArray( categoryTerms ) ) {
                categoryTerms.forEach( function ( term ) {
                    categoryOptions.push( {
                        label: term.name,
                        value: term.slug
                    } );
                } );
            }

            return createElement(
                Fragment,
                {},
                createElement(
                    InspectorControls,
                    {},
                    createElement(
                        PanelBody,
                        {
                            title: __( 'Documentation Cards Settings', 'blue-bird-media-member-market' ),
                            initialOpen: true
                        },
                        createElement( RangeControl, {
                            label: __( 'Items per page', 'blue-bird-media-member-market' ),
                            value: attributes.count || 4,
                            onChange: function ( value ) {
                                setAttributes( { count: value || 1 } );
                            },
                            min: 1,
                            max: 12,
                            help: __( 'This controls how many documentation cards show on each frontend page.', 'blue-bird-media-member-market' )
                        } ),
                        createElement( ToggleControl, {
                            label: __( 'Enable pagination', 'blue-bird-media-member-market' ),
                            checked: attributes.enablePagination !== false,
                            onChange: function ( value ) {
                                setAttributes( { enablePagination: !! value } );
                            },
                            help: attributes.enablePagination !== false
                                ? __( 'Page links appear on the frontend when there are more matching cards than the items per page value.', 'blue-bird-media-member-market' )
                                : __( 'All matching cards will be limited only by the items per page value, without page links.', 'blue-bird-media-member-market' )
                        } ),
                        createElement( SelectControl, {
                            label: __( 'Columns', 'blue-bird-media-member-market' ),
                            value: attributes.columns || 2,
                            options: [
                                { label: __( '1 column', 'blue-bird-media-member-market' ), value: 1 },
                                { label: __( '2 columns', 'blue-bird-media-member-market' ), value: 2 },
                                { label: __( '3 columns', 'blue-bird-media-member-market' ), value: 3 },
                                { label: __( '4 columns', 'blue-bird-media-member-market' ), value: 4 }
                            ],
                            onChange: function ( value ) {
                                setAttributes( { columns: parseInt( value, 10 ) || 2 } );
                            }
                        } ),
                        categoryTerms === undefined
                            ? createElement( Spinner )
                            : createElement( SelectControl, {
                                label: __( 'Documentation category', 'blue-bird-media-member-market' ),
                                value: attributes.categorySlug || '',
                                options: categoryOptions,
                                onChange: function ( value ) {
                                    setAttributes( { categorySlug: value } );
                                }
                            } )
                    )
                ),
                createElement(
                    Placeholder,
                    {
                        icon: 'media-document',
                        label: __( 'Documentation Cards', 'blue-bird-media-member-market' ),
                        instructions: __( 'Drop dynamic documentation cards anywhere and keep them synced to your documentation entries. Pagination links only appear on the frontend.', 'blue-bird-media-member-market' )
                    },
                    createElement( ServerSideRender, {
                        block: 'bluebird/documentation-cards',
                        attributes: attributes
                    } )
                )
            );
        },
        save: function () {
            return null;
        }
    } );
} )(
    window.wp.blocks,
    window.wp.blockEditor,
    window.wp.components,
    window.wp.element,
    window.wp.data,
    window.wp.i18n,
    window.wp.serverSideRender
);
