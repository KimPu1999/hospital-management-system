import EnterpriseReadWorkspace from '../../../components/EnterpriseReadWorkspace';
export default async function Page({params}:{params:Promise<{slug?:string[]}>}){return <EnterpriseReadWorkspace domain="assets" slug={['fixed-assets',...((await params).slug??[])]}/>}
