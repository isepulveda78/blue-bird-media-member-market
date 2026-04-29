( function ( blocks, element, components, blockEditor, data ) {
    var registerBlockType = blocks.registerBlockType;
    var el = element.createElement;
    var Fragment = element.Fragment;
    var InspectorControls = blockEditor.InspectorControls;
    var useSelect = data.useSelect;
    var PanelBody = components.PanelBody;
    var SelectControl = components.SelectControl;
    var TextControl = components.TextControl;
    var Notice = components.Notice;
    var Spinner = components.Spinner;
    var BaseControl = components.BaseControl;

    registerBlockType( 'bluebird-member-market/plan-button', {
        title: 'Member Market Plan Button',
        icon: 'tickets-alt',
        category: 'widgets',
        attributes: {
            planId: {
                type: 'number',
                default: 0
            },
            planSlug: {
                type: 'string',
                default: ''
            },
            label: {
                type: 'string',
                default: ''
            },
            fallbackLabel: {
                type: 'string',
                default: ''
            },
            fallbackUrl: {
                type: 'string',
                default: ''
            },
            buttonStyle: {
                type: 'string',
                default: 'cta-secondary'
            },
            redirectTo: {
                type: 'string',
                default: ''
            }
        },
        edit: function ( props ) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;
            var planPosts = useSelect(
                function ( select ) {
                    return select( 'core' ).getEntityRecords( 'postType', 'bluebird_mm_plan', {
                        per_page: 100,
                        status: 'publish',
                        orderby: 'title',
                        order: 'asc'
                    } );
                },
                []
            );

            var options = [ { label: 'Select a plan', value: 0 } ];

            if ( Array.isArray( planPosts ) ) {
                planPosts.forEach( function ( plan ) {
                    options.push( {
                        label: plan.title && plan.title.rendered ? plan.title.rendered.replace( /<[^>]+>/g, '' ) : 'Untitled plan',
                        value: plan.id
                    } );
                } );
            }

            var selectedPlan = Array.isArray( planPosts )
                ? planPosts.find( function ( plan ) {
                    return Number( plan.id ) === Number( attributes.planId )
                        || ( attributes.planSlug && plan.slug === attributes.planSlug );
                } )
                : null;

            var previewLabel = attributes.label || ( selectedPlan && selectedPlan.title && selectedPlan.title.rendered
                ? selectedPlan.title.rendered.replace( /<[^>]+>/g, '' )
                : attributes.fallbackLabel || 'Choose plan' );

            return el(
                Fragment,
                {},
                el(
                    InspectorControls,
                    {},
                    el(
                        PanelBody,
                        { title: 'Plan Button Settings', initialOpen: true },
                        planPosts === undefined
                            ? el( Spinner )
                            : el( SelectControl, {
                                label: 'Membership plan',
                                value: attributes.planId || 0,
                                options: options,
                                onChange: function ( value ) {
                                    var nextPlanId = parseInt( value, 10 ) || 0;
                                    var nextPlan = Array.isArray( planPosts )
                                        ? planPosts.find( function ( plan ) { return Number( plan.id ) === nextPlanId; } )
                                        : null;

                                    setAttributes( {
                                        planId: nextPlanId,
                                        planSlug: nextPlan && nextPlan.slug ? nextPlan.slug : ''
                                    } );
                                }
                            } ),
                        el( TextControl, {
                            label: 'Button label override',
                            value: attributes.label || '',
                            onChange: function ( value ) {
                                setAttributes( { label: value } );
                            },
                            help: 'Leave blank to use the plan button label from Member Market.'
                        } ),
                        el( SelectControl, {
                            label: 'Button style',
                            value: attributes.buttonStyle || 'cta-secondary',
                            options: [
                                { label: 'Orange outline', value: 'cta-secondary' },
                                { label: 'Blue solid', value: 'cta-primary' },
                                { label: 'White solid', value: 'cta-white' }
                            ],
                            onChange: function ( value ) {
                                setAttributes( { buttonStyle: value } );
                            }
                        } ),
                        el( TextControl, {
                            label: 'Redirect after checkout',
                            value: attributes.redirectTo || '',
                            onChange: function ( value ) {
                                setAttributes( { redirectTo: value } );
                            },
                            help: 'Optional. Leave blank to return to the current page.'
                        } )
                    )
                ),
                el(
                    'div',
                    { className: 'components-placeholder is-large' },
                    ! Array.isArray( planPosts )
                        ? el( 'p', {}, 'Loading plans…' )
                        : options.length === 1
                            ? el(
                                Notice,
                                { status: 'warning', isDismissible: false },
                                'No published plans found yet. Create a plan in Member Market first.'
                            )
                            : el(
                                Fragment,
                                {},
                                el( 'p', { style: { marginBottom: '12px', fontWeight: '600' } }, 'Member Market plan button' ),
                                el(
                                    'div',
                                    { style: { width: '100%', maxWidth: '420px', marginBottom: '16px' } },
                                    el(
                                        BaseControl,
                                        { label: 'Membership plan' },
                                        el( SelectControl, {
                                            value: attributes.planId || 0,
                                            options: options,
                                            onChange: function ( value ) {
                                                var nextPlanId = parseInt( value, 10 ) || 0;
                                                var nextPlan = Array.isArray( planPosts )
                                                    ? planPosts.find( function ( plan ) { return Number( plan.id ) === nextPlanId; } )
                                                    : null;

                                                setAttributes( {
                                                    planId: nextPlanId,
                                                    planSlug: nextPlan && nextPlan.slug ? nextPlan.slug : ''
                                                } );
                                            }
                                        } )
                                    )
                                ),
                                el(
                                    'div',
                                    {
                                        className: 'wp-block-button ' + ( attributes.buttonStyle || 'cta-secondary' )
                                    },
                                    el(
                                        'span',
                                        { className: 'wp-block-button__link wp-element-button' },
                                        previewLabel
                                    )
                                ),
                                selectedPlan
                                    ? el( 'p', { style: { marginTop: '12px', opacity: 0.7 } }, 'Connected plan: ' + previewLabel )
                                    : el( 'p', { style: { marginTop: '12px', opacity: 0.7 } }, 'Choose a plan from the sidebar.' )
                            )
                )
            );
        },
        save: function () {
            return null;
        }
    } );
} )( window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.data );
