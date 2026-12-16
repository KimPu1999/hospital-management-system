import SpecializedClinicalWorkspace from '../../../components/SpecializedClinicalWorkspace';
export default async function DialysisPage({params}:{params:Promise<{slug?:string[]}>}){return <SpecializedClinicalWorkspace kind="dialysis" slug={(await params).slug}/>}
