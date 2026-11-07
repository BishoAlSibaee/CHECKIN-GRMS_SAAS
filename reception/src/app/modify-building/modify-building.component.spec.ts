import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { ModifyBuildingComponent } from './modify-building.component';

describe('ModifyBuildingComponent', () => {
  let component: ModifyBuildingComponent;
  let fixture: ComponentFixture<ModifyBuildingComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ ModifyBuildingComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(ModifyBuildingComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
