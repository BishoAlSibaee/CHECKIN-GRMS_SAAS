import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ModifyControlComponent } from './modify-control.component';

describe('ModifyControlComponent', () => {
  let component: ModifyControlComponent;
  let fixture: ComponentFixture<ModifyControlComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ModifyControlComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(ModifyControlComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
