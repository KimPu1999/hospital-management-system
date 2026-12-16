import SpecializedClinicalWorkspace from '../../../components/SpecializedClinicalWorkspace';
export default async function EndoscopyPage({params}:{params:Promise<{slug?:string[]}>}){return <SpecializedClinicalWorkspace kind="endoscopy" slug={(await params).slug}/>}
