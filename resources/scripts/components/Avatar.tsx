import React from 'react';
import BoringAvatar, { AvatarProps } from 'boring-avatars';

const palette = ['#FFAD08', '#EDD75A', '#73B06F', '#0C8F8F', '#587291'];

type Props = Omit<AvatarProps, 'colors'>;

const _Avatar = ({ variant = 'beam', ...props }: AvatarProps) => (
    <BoringAvatar colors={palette} variant={variant} {...props} />
);

const _UserAvatar = ({ size = '100%' }: Omit<Props, 'name'>) => (
    <img
        src={'/raptor/emblem.png'}
        alt={'User account'}
        style={{ width: size, height: size, objectFit: 'contain', display: 'block' }}
    />
);

_Avatar.displayName = 'Avatar';
_UserAvatar.displayName = 'Avatar.User';

const Avatar = Object.assign(_Avatar, {
    User: _UserAvatar,
});

export default Avatar;
