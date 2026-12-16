import AnalyticsWorkspace from '../../../components/AnalyticsWorkspace';
export default async function Page({params}:{params:Promise<{slug?:string[]}>}){return <AnalyticsWorkspace slug={['ai-governance',...((await params).slug||[])]}/>}
