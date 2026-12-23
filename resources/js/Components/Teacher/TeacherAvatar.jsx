import React, { useEffect, useState } from 'react';

/**
 * Local avatar: renders the stored image when available, otherwise a lightweight
 * initials badge. Never makes a third-party request (ui-avatars.com etc.).
 */
export default function TeacherAvatar({
    src,
    name = '',
    className = '',
    textSize = 'text-sm',
    loading = 'lazy',
}) {
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        setFailed(false);
    }, [src]);

    if (src && !failed) {
        return (
            <img
                src={src}
                alt={name || 'کاربر'}
                loading={loading}
                decoding="async"
                className={`h-full w-full object-cover ${className}`}
                onError={() => setFailed(true)}
            />
        );
    }

    const label = String(name || 'کاربر').trim();
    const initial = label ? Array.from(label)[0] : 'E';

    return (
        <div
            role="img"
            aria-label={label}
            className={`flex h-full w-full select-none items-center justify-center bg-gradient-to-br from-[#0A58CA] to-[#1683F7] font-black leading-none text-white ${textSize} ${className}`}
        >
            {initial}
        </div>
    );
}
