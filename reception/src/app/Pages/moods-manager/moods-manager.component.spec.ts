import { ComponentFixture, TestBed } from '@angular/core/testing';

import { MoodsManagerComponent } from './moods-manager.component';

describe('MoodsManagerComponent', () => {
  let component: MoodsManagerComponent;
  let fixture: ComponentFixture<MoodsManagerComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ MoodsManagerComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(MoodsManagerComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
