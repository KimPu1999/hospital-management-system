import CommunicationsWorkspace from '../../../components/CommunicationsWorkspace';
export default async function Page({params}:{params:Promise<{slug?:string[]}>}){return <CommunicationsWorkspace slug={['messages',...((await params).slug||[])]}/>}
