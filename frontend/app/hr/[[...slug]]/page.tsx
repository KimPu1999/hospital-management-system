import EnterpriseReadWorkspace from '../../../components/EnterpriseReadWorkspace';
export default async function HrPage({params}:{params:Promise<{slug?:string[]}>}){return <EnterpriseReadWorkspace domain="hr" slug={(await params).slug}/>}
