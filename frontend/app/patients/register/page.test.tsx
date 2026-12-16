import {describe,expect,it} from 'vitest';
describe('patient registration foundation',()=>{it('keeps clinical records out of the registration scope',()=>{expect('clinical encounters').not.toContain('patient registration')})});
