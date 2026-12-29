import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import {
	Disabled,
	FormTokenField,
	PanelBody,
	Placeholder,
} from '@wordpress/components';
import { useDebounce } from '@wordpress/compose';
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { useState } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

import metadata from './block.json';

function UsersControl( { userIds, onChange } ) {
	const [ search, setSearch ] = useState( '' );
	const debouncedSetSearch = useDebounce( setSearch, 250 );

	const { selectedUsers, foundUsers } = useSelect(
		( select ) => {
			const { getUsers } = select( coreStore );

			return {
				selectedUsers: userIds.length
					? getUsers( {
							include: userIds,
							per_page: 100,
							_fields: 'id,name',
					  } )
					: undefined,
				foundUsers: getUsers( {
					search,
					per_page: 20,
					orderby: 'name',
					_fields: 'id,name',
				} ),
			};
		},
		[ userIds, search ]
	);

	const names = new Map();

	[ ...( selectedUsers ?? [] ), ...( foundUsers ?? [] ) ].forEach( ( user ) =>
		names.set( user.id, decodeEntities( user.name ) )
	);

	// Users can have the same name, add the ID to keep the tokens unique.
	const getLabel = ( id ) => {
		if ( ! names.has( id ) ) {
			return `#${ id }`;
		}

		const name = names.get( id );
		const isUnique =
			[ ...names.values() ].filter( ( value ) => value === name )
				.length === 1;

		return isUnique ? name : `${ name } (#${ id })`;
	};

	const idsByLabel = new Map(
		[ ...userIds, ...names.keys() ].map( ( id ) => [ getLabel( id ), id ] )
	);

	return (
		<FormTokenField
			label={ __( 'Users', 'orbis-timesheets' ) }
			value={ userIds.map( getLabel ) }
			suggestions={ ( foundUsers ?? [] ).map( ( { id } ) =>
				getLabel( id )
			) }
			onInputChange={ debouncedSetSearch }
			onChange={ ( labels ) =>
				onChange( [
					...new Set(
						labels
							.map( ( label ) => idsByLabel.get( label ) )
							.filter( Boolean )
					),
				] )
			}
			__experimentalExpandOnFocus
			__next40pxDefaultSize
		/>
	);
}

function Edit( { attributes, setAttributes } ) {
	const { userIds } = attributes;

	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'orbis-timesheets' ) }>
					<UsersControl
						userIds={ userIds }
						onChange={ ( value ) =>
							setAttributes( { userIds: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			{ userIds.length ? (
				<Disabled>
					<ServerSideRender
						block={ metadata.name }
						attributes={ attributes }
					/>
				</Disabled>
			) : (
				<Placeholder
					icon="clock"
					label={ __( 'Daily Hours by User', 'orbis-timesheets' ) }
					instructions={ __(
						'Select one or more users in the block settings.',
						'orbis-timesheets'
					) }
				/>
			) }
		</div>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
