import React, { memo } from 'react';
import { ServerContext } from '@/state/server';
import Can from '@/components/elements/Can';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import isEqual from 'react-fast-compare';
import Spinner from '@/components/elements/Spinner';
import Features from '@feature/Features';
import Console from '@/components/server/console/Console';
import StatGraphs from '@/components/server/console/StatGraphs';
import PowerButtons from '@/components/server/console/PowerButtons';
import ServerDetailsBlock from '@/components/server/console/ServerDetailsBlock';
import { Alert } from '@/components/elements/alert';

import BeforeContent from '@blueprint/components/Server/Terminal/BeforeContent';
import AfterContent from '@blueprint/components/Server/Terminal/AfterContent';

export type PowerAction = 'start' | 'stop' | 'restart' | 'kill';

const RaptorFS25Management = () => {
    const server = ServerContext.useStoreState((state) => state.server.data!);
    const { connected, instance } = ServerContext.useStoreState((state) => state.socket);
    const installing = ServerContext.useStoreState((state) => state.server.isInstalling);
    if (!server.dockerImage.includes('raptor-fs25:')) return null;
    const link = (key: string, path: string) => {
        const variable = server.variables.find((v) => v.envVariable === key);
        const allocation = server.allocations.find((a) => a.port === Number(variable?.serverValue));
        if (!allocation) return null;
        const host = allocation.alias || allocation.ip;
        return `http://${host.includes(':') ? `[${host}]` : host}:${allocation.port}${path}`;
    };
    const vnc = link('FS25_NOVNC_PORT', '/vnc.html?resize=remote&autoconnect=1');
    const web = link('FS25_WEB_PORT', '/');
    const disabled = !connected || !instance || installing || server.isTransferring || server.isNodeUnderMaintenance || !['raptor-fs25:v2', 'raptor-fs25:v3'].includes(server.dockerImage);
    const style = { display: 'inline-block', padding: '10px 14px', borderRadius: 6, color: 'white', margin: 4 };
    return <div className={'mb-4 p-4 rounded bg-gray-700'}>
        <h2 className={'text-lg font-semibold text-green-400'}>Farming Simulator 25</h2>
        <Can action={'control.console'}>
            {vnc && <a style={{ ...style, background: '#16763b' }} href={vnc} target={'_blank'} rel={'noopener noreferrer'}>Open noVNC Desktop</a>}
            {web && <a style={{ ...style, background: '#214bd5' }} href={web} target={'_blank'} rel={'noopener noreferrer'}>Open FS25 Web Administration</a>}
            <button type={'button'} disabled={disabled} style={{ ...style, background: '#a65d08', opacity: disabled ? 0.5 : 1 }} onClick={() => instance && instance.send('send command', 'raptor-fs25-start')}>Start Dedicated Server</button>
            <button type={'button'} disabled={disabled} style={{ ...style, background: '#475569', opacity: disabled ? 0.5 : 1 }} onClick={() => instance && instance.send('send command', 'raptor-fs25-status')}>Check Status</button>
        </Can>
        <p className={'text-xs mt-2'}>Use GIANTS web administration to save and stop the game. Management interfaces require separate authentication.</p>
    </div>;
};

const ServerConsoleContainer = () => {
    const name = ServerContext.useStoreState((state) => state.server.data!.name);
    const description = ServerContext.useStoreState((state) => state.server.data!.description);
    const isInstalling = ServerContext.useStoreState((state) => state.server.isInstalling);
    const isTransferring = ServerContext.useStoreState((state) => state.server.data!.isTransferring);
    const eggFeatures = ServerContext.useStoreState((state) => state.server.data!.eggFeatures, isEqual);
    const isNodeUnderMaintenance = ServerContext.useStoreState((state) => state.server.data!.isNodeUnderMaintenance);

    return (
        <ServerContentBlock title={'Console'}>
            {(isNodeUnderMaintenance || isInstalling || isTransferring) && (
                <Alert type={'warning'} className={'mb-4'}>
                    {isNodeUnderMaintenance
                        ? 'The node of this server is currently under maintenance and all actions are unavailable.'
                        : isInstalling
                        ? 'This server is currently running its installation process and most actions are unavailable.'
                        : 'This server is currently being transferred to another node and all actions are unavailable.'}
                </Alert>
            )}
            <BeforeContent />
            <RaptorFS25Management />
            <div className={'grid grid-cols-4 gap-4 mb-4'}>
                <div className={'hidden sm:block sm:col-span-2 lg:col-span-3 pr-4'}>
                    <h1 className={'font-header font-medium text-2xl text-gray-50 leading-relaxed line-clamp-1'}>
                        {name}
                    </h1>
                    <p className={'text-sm line-clamp-2'}>{description}</p>
                </div>
                <div className={'col-span-4 sm:col-span-2 lg:col-span-1 self-end'}>
                    <Can action={['control.start', 'control.stop', 'control.restart']} matchAny>
                        <PowerButtons className={'flex sm:justify-end space-x-2'} />
                    </Can>
                </div>
            </div>
            <div className={'grid grid-cols-4 gap-2 sm:gap-4 mb-4'}>
                <div className={'flex col-span-4 lg:col-span-3'}>
                    <Spinner.Suspense>
                        <Console />
                    </Spinner.Suspense>
                </div>
                <ServerDetailsBlock className={'col-span-4 lg:col-span-1 order-last lg:order-none'} />
            </div>
            <div className={'grid grid-cols-1 md:grid-cols-3 gap-2 sm:gap-4'}>
                <Spinner.Suspense>
                    <StatGraphs />
                </Spinner.Suspense>
            </div>
            <AfterContent />
            <Features enabled={eggFeatures} />
        </ServerContentBlock>
    );
};

export default memo(ServerConsoleContainer, isEqual);
