import SpecializedClinicalWorkspace from '../../../components/SpecializedClinicalWorkspace';
export default async function PediatricsPage({params}:{params:Promise<{slug?:string[]}>}){return <SpecializedClinicalWorkspace kind="pediatrics" slug={(await params).slug}/>}
