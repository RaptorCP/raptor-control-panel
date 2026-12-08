const colors = require('tailwindcss/colors');

const gray = {50:'#f7f7fc',100:'#edeef7',200:'#d7daeb',300:'#b6bdd5',400:'#969fba',500:'#76819e',600:'#505c78',700:'#252c42',800:'#171c2c',900:'#0d111d'};

module.exports = {
    content: [
        './resources/scripts/**/*.{js,ts,tsx}',
    ],
    theme: {
        extend: {
            fontFamily: {
                header: ['"IBM Plex Sans"', '"Roboto"', 'system-ui', 'sans-serif'],
            },
            colors: {
                black: '#090d17',
                // "primary" and "neutral" are deprecated, prefer the use of "blue" and "gray"
                // in new code.
                primary: colors.violet,
                gray: gray,
                neutral: gray,
                cyan: colors.orange,
            },
            fontSize: {
                '2xs': '0.625rem',
            },
            transitionDuration: {
                250: '250ms',
            },
            borderColor: theme => ({
                default: theme('colors.neutral.400', 'currentColor'),
            }),
        },
    },
    plugins: [
        require('@tailwindcss/line-clamp'),
        require('@tailwindcss/forms')({
            strategy: 'class',
        }),
    ]
};
