import React from 'react';
import Icon from '@/components/elements/Icon';
import { IconDefinition } from '@fortawesome/free-solid-svg-icons';
import classNames from 'classnames';
import styles from './style.module.css';
import useFitText from 'use-fit-text';
import CopyOnClick from '@/components/elements/CopyOnClick';

interface StatBlockProps {
    title: string;
    copyOnClick?: string;
    color?: string | undefined;
    icon: IconDefinition;
    children: React.ReactNode;
    className?: string;
}

export default ({ title, copyOnClick, icon, color, className, children }: StatBlockProps) => {
    const { fontSize, ref } = useFitText({ minFontSize: 8, maxFontSize: 500 });

    // Raptor global server statistics icon colours.
    const iconColors: Record<string, string> = {
        'Address': '#2563eb',
        'Uptime': '#eab308',
        'CPU Load': '#9333ea',
        'Memory': '#16a34a',
        'Disk': '#ea580c',
        'Network (Inbound)': '#0891b2',
        'Network (Outbound)': '#db2777',
        'Players Online': '#4f46e5',
    };

    const warningColors: Record<string, string> = {
        'bg-yellow-500': '#eab308',
        'bg-red-500': '#dc2626',
    };

    const iconBackground =
        (color && warningColors[color]) ||
        iconColors[title] ||
        undefined;


    return (
        <CopyOnClick text={copyOnClick}>
            <div className={classNames(styles.stat_block, 'bg-gray-600', className)}>
                <div className={classNames(styles.status_bar, color || 'bg-gray-700')} />
                <div
                    className={classNames(styles.icon, color || 'bg-gray-700')}
                    ref={(element) => {
                        if (element && iconBackground) {
                            element.style.setProperty(
                                'background-color',
                                iconBackground,
                                'important'
                            );
                            element.style.setProperty(
                                'background-image',
                                'none',
                                'important'
                            );
                        }
                    }}
                    style={iconBackground ? {
                        backgroundColor: iconBackground,
                        backgroundImage: 'none',
                        borderRadius: '10px',
                        width: '56px',
                        height: '56px',
                        minWidth: '56px',
                        flexShrink: 0,
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        transition: 'background-color 200ms ease',
                    } : undefined}
                >
                    <Icon
                        icon={icon}
                        className={'text-white'}
                    />
                </div>
                <div className={'flex flex-col justify-center overflow-hidden w-full'}>
                    <p className={'font-header font-medium leading-tight text-xs md:text-sm text-gray-200'}>{title}</p>
                    <div
                        ref={ref}
                        className={'h-[1.75rem] w-full font-semibold text-gray-50 truncate'}
                        style={{ fontSize }}
                    >
                        {children}
                    </div>
                </div>
            </div>
        </CopyOnClick>
    );
};
