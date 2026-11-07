import { TestBed } from '@angular/core/testing';

import { ModifyLogoService } from './modify-logo.service';

describe('ModifyLogoService', () => {
  beforeEach(() => TestBed.configureTestingModule({}));

  it('should be created', () => {
    const service: ModifyLogoService = TestBed.get(ModifyLogoService);
    expect(service).toBeTruthy();
  });
});
