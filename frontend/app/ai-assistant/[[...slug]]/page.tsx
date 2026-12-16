import AnalyticsWorkspace from '../../../components/AnalyticsWorkspace';
export default async function Page({params}:{params:Promise<{slug?:string[]}>}){return <AnalyticsWorkspace slug={['ai-assistant',...((await params).slug||[])]}/>}
