import SpecializedClinicalWorkspace from '../../../components/SpecializedClinicalWorkspace';
export default async function CardiologyPage({params}:{params:Promise<{slug?:string[]}>}){return <SpecializedClinicalWorkspace kind="cardiology" slug={(await params).slug}/>}
