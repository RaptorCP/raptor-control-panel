import React, { forwardRef } from 'react';
import { Form } from 'formik';
import styled from 'styled-components/macro';
import FlashMessageRender from '@/components/FlashMessageRender';
import tw from 'twin.macro';

import Attribution from '@blueprint/extends/Attribution';
import BeforeContent from '@blueprint/components/Authentication/Container/BeforeContent';
import AfterContent from '@blueprint/components/Authentication/Container/AfterContent';

type Props = React.DetailedHTMLProps<React.FormHTMLAttributes<HTMLFormElement>, HTMLFormElement> & {
    title?: string;
};

const Container = styled.div`
    width: min(980px, calc(100% - 32px)); margin: 50px auto;
    & > h2 { font-size: 14px; text-transform: uppercase; letter-spacing: .15em; color: #adb5ce; }
    & .raptor-auth-shell { display: grid; grid-template-columns: .9fr 1.1fr; border-radius: 28px; overflow: hidden; border: 1px solid #ffffff20; box-shadow: 0 30px 100px #0007; }
    & .raptor-auth-brand { background: radial-gradient(ellipse at 20% 20%,#773b3544,transparent 70%),linear-gradient(145deg,#272039,#171c2d); padding: 48px 32px; display: flex; flex-direction: column; justify-content: center; }
    & .raptor-auth-brand img { width: 145px; margin: 0 0 28px; filter: drop-shadow(0 0 30px #ff8a3230); }
    & .raptor-auth-brand h1 { font-size: 38px; line-height: 1.1; font-weight: 700; margin: 0 0 16px; }
    & .raptor-auth-brand p { color: #b8bed2; font-size: 13px; line-height: 1.7; }
    & .raptor-auth-form { padding: 44px 36px; background: #1b2235; }
    & .raptor-auth-form label { color: #c6cce0; }
    & .raptor-auth-form input { background: #101727; color: #f6f7ff; border: 1px solid #39435f; border-radius: 10px; }
    & .raptor-auth-form button[type=submit] { background: linear-gradient(100deg,#ed7527,#ffa551); color: #20140b; border: 0; border-radius: 12px; font-weight: 700; }
    & .raptor-auth-form a { color: #c8b6ff; }
    @media(max-width:700px) { & .raptor-auth-shell { grid-template-columns: 1fr; } & .raptor-auth-brand { padding: 24px; } & .raptor-auth-brand img { width: 65px; margin-bottom: 16px; } & .raptor-auth-brand h1 { font-size: 28px; } & .raptor-auth-form { padding: 28px 24px; } }
`;

export default forwardRef<HTMLFormElement, Props>(({ title, ...props }, ref) => (
    <Container>
        {title && <h2 css={tw`text-3xl text-center text-neutral-100 font-medium py-4`}>{title}</h2>}
        <FlashMessageRender css={tw`mb-2 px-1`} />
        <BeforeContent />
        <Form {...props} ref={ref}>
            <div className={'raptor-auth-shell'}>
                <div className={'raptor-auth-brand'}>
                    <img src={'/raptor/emblem.png'} alt={'Raptor Panel'} css={tw`block w-48 md:w-64 mx-auto`} />
                    <h1>Unleash your<br />next adventure.</h1>
                    <p>RAPTOR PANEL<br />POWER. PERFORMANCE. CONTROL.</p>
                </div>
                <div className={'raptor-auth-form'}>{props.children}</div>
            </div>
        </Form>
        <AfterContent />
        <p css={tw`text-center text-neutral-500 text-xs mt-4`}>
            
            <a href={'https://www.raptorcp.dev/'} target={'_blank'} rel={'noopener noreferrer'} style={{ color: 'inherit', textDecoration: 'underline', textUnderlineOffset: '3px' }}>
                            &copy; {new Date().getFullYear()} Raptor Panel. All rights reserved.
                        </a>
            <Attribution />
        </p>
    </Container>
));
