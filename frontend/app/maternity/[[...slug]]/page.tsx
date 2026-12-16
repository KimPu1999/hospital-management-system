import SpecializedClinicalWorkspace from '../../../components/SpecializedClinicalWorkspace';
export default async function MaternityPage({params}:{params:Promise<{slug?:string[]}>}){return <SpecializedClinicalWorkspace kind="maternity" slug={(await params).slug}/>}
