import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import PersonDetail from '@/components/PersonDetail.vue';
import type { SwapiPerson, SwapiFilm } from '@/types';
import axios from 'axios';

const mockPerson: SwapiPerson = {
  uid: '1',
  name: 'Luke Skywalker',
  gender: 'male',
  birth_year: '19BBY',
  height: '172',
  mass: '77',
  hair_color: 'blond',
  eye_color: 'blue',
  skin_color: 'fair',
  homeworld: 'Tatooine',
  url: 'https://www.swapi.tech/api/people/1',
};

describe('PersonDetail', () => {
  describe('Modal Visibility', () => {
    it('should not render modal when isOpen is false', () => {
      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: false,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      expect(wrapper.find('.fixed.inset-0').exists()).toBe(false);
    });

    it('should render modal when isOpen is true', () => {
      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      expect(wrapper.find('.fixed.inset-0').exists()).toBe(true);
      wrapper.unmount();
    });
  });

  describe('Person Information Display', () => {
    it('should display person name in header', () => {
      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      expect(wrapper.text()).toContain('Luke Skywalker');
      wrapper.unmount();
    });

    it('should display all person attributes', () => {
      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      expect(wrapper.text()).toContain('male');
      expect(wrapper.text()).toContain('19BBY');
      expect(wrapper.text()).toContain('172 cm');
      expect(wrapper.text()).toContain('77 kg');
      expect(wrapper.text()).toContain('blond');
      expect(wrapper.text()).toContain('blue');
      wrapper.unmount();
    });

    it('should handle missing optional attributes gracefully', () => {
      const personWithMissingData: SwapiPerson = {
        uid: '2',
        name: 'R2-D2',
        url: 'https://www.swapi.tech/api/people/2',
      };

      const wrapper = mount(PersonDetail, {
        props: {
          person: personWithMissingData,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      expect(wrapper.text()).toContain('R2-D2');
      expect(wrapper.text()).not.toContain('Gender');
      expect(wrapper.text()).not.toContain('Birth Year');
      wrapper.unmount();
    });

    it('should display homeworld when provided', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            films: [],
          },
        },
      };

      const axiosGetSpy = vi.spyOn(axios, 'get').mockResolvedValue(mockExtendedResponse);

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: false,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      // Open the modal after mounting with mock in place
      await wrapper.setProps({ isOpen: true });
      await flushPromises();

      expect(wrapper.text()).toContain('Homeworld');
      expect(wrapper.text()).toContain('Tatooine');
      axiosGetSpy.mockRestore();
      wrapper.unmount();
    });
  });

  describe('Modal Interactions', () => {
    it('should emit close event when close button is clicked', async () => {
      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      const closeButton = wrapper.find('button[aria-label="Close"]');
      await closeButton.trigger('click');

      expect(wrapper.emitted('close')).toBeTruthy();
      expect(wrapper.emitted('close')).toHaveLength(1);
      wrapper.unmount();
    });

    it('should emit close event when Close footer button is clicked', async () => {
      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      const closeButtons = wrapper.findAll('button');
      const footerCloseButton = closeButtons.find(btn => btn.text() === 'Close');
      expect(footerCloseButton).toBeDefined();
      
      await footerCloseButton!.trigger('click');

      expect(wrapper.emitted('close')).toBeTruthy();
      expect(wrapper.emitted('close')).toHaveLength(1);
      wrapper.unmount();
    });

    it('should emit close event when clicking backdrop', async () => {
      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      const backdrop = wrapper.find('.fixed.inset-0');
      await backdrop.trigger('click.self');

      expect(wrapper.emitted('close')).toBeTruthy();
      wrapper.unmount();
    });

    it('should not emit close when clicking modal content', async () => {
      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      const modalContent = wrapper.find('.bg-white.rounded-lg');
      await modalContent.trigger('click');

      expect(wrapper.emitted('close')).toBeFalsy();
      wrapper.unmount();
    });
  });

  describe('Section Organization', () => {
    it('should display Personal Information section', () => {
      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      expect(wrapper.text()).toContain('Personal Information');
      wrapper.unmount();
    });

    it('should display Appearance section', () => {
      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      expect(wrapper.text()).toContain('Appearance');
      wrapper.unmount();
    });

    it('should display Additional Information section when homeworld exists', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            films: [],
          },
        },
      };

      const axiosGetSpy = vi.spyOn(axios, 'get').mockResolvedValue(mockExtendedResponse);

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: false,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      // Open the modal after mounting with mock in place
      await wrapper.setProps({ isOpen: true });
      await flushPromises();

      expect(wrapper.text()).toContain('Additional Information');
      axiosGetSpy.mockRestore();
      wrapper.unmount();
    });

    it('should not display Additional Information section when homeworld is missing', () => {
      const personWithoutHomeworld: SwapiPerson = {
        uid: '3',
        name: 'C-3PO',
        url: 'https://www.swapi.tech/api/people/3',
      };

      const wrapper = mount(PersonDetail, {
        props: {
          person: personWithoutHomeworld,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      expect(wrapper.text()).not.toContain('Additional Information');
      wrapper.unmount();
    });
  });

  describe('Teleport Integration', () => {
    it('should use Teleport component for modal rendering', () => {
      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      // When Teleport is stubbed, content is rendered inline
      expect(wrapper.find('.fixed.inset-0').exists()).toBe(true);
      
      wrapper.unmount();
    });
  });

  describe('Accessibility', () => {
    it('should have aria-label on close button', () => {
      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      const closeButton = wrapper.find('button[aria-label="Close"]');
      expect(closeButton.exists()).toBe(true);
      expect(closeButton.attributes('aria-label')).toBe('Close');
      wrapper.unmount();
    });

    it('should support keyboard navigation with close button', async () => {
      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      const closeButton = wrapper.find('button[aria-label="Close"]');
      expect(closeButton.element.tagName).toBe('BUTTON');
      wrapper.unmount();
    });
  });

  describe('Extended Person Data Fetching', () => {
    beforeEach(() => {
      vi.clearAllMocks();
    });

    afterEach(() => {
      vi.restoreAllMocks();
    });

    it('should fetch extended person data when modal opens', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            films: [
              'https://www.swapi.tech/api/films/1',
              'https://www.swapi.tech/api/films/2',
            ],
          },
        },
      };

      const axiosGetSpy = vi.spyOn(axios, 'get').mockResolvedValue(mockExtendedResponse);

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      await flushPromises();

      expect(axiosGetSpy).toHaveBeenCalledWith(
        '/api/v1/swapi/people/1',
        { params: { extended: true } }
      );

      wrapper.unmount();
    });

    it('should not fetch extended data when modal is closed', async () => {
      const axiosGetSpy = vi.spyOn(axios, 'get');

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: false,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      await flushPromises();

      expect(axiosGetSpy).not.toHaveBeenCalled();

      wrapper.unmount();
    });

    it('should fetch film details from extended person data', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            films: [
              'https://www.swapi.tech/api/films/1',
              'https://www.swapi.tech/api/films/2',
            ],
          },
        },
      };

      const mockFilm1 = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            episode_id: 4,
            url: 'https://www.swapi.tech/api/films/1',
          },
        },
      };

      const mockFilm2 = {
        data: {
          data: {
            uid: '2',
            title: 'The Empire Strikes Back',
            episode_id: 5,
            url: 'https://www.swapi.tech/api/films/2',
          },
        },
      };

      const axiosGetSpy = vi.spyOn(axios, 'get')
        .mockResolvedValueOnce(mockExtendedResponse)
        .mockResolvedValueOnce(mockFilm1)
        .mockResolvedValueOnce(mockFilm2);

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      await flushPromises();

      expect(axiosGetSpy).toHaveBeenCalledTimes(3);
      expect(axiosGetSpy).toHaveBeenNthCalledWith(2, '/api/v1/swapi/films/1');
      expect(axiosGetSpy).toHaveBeenNthCalledWith(3, '/api/v1/swapi/films/2');

      wrapper.unmount();
    });

    it('should handle errors when fetching extended data', async () => {
      const consoleErrorSpy = vi.spyOn(console, 'error').mockImplementation(() => {});
      const axiosGetSpy = vi.spyOn(axios, 'get').mockRejectedValue(new Error('Network error'));

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      await flushPromises();

      expect(wrapper.text()).toContain('Failed to load films data');
      expect(consoleErrorSpy).toHaveBeenCalledWith(
        'Error fetching extended person data:',
        expect.any(Error)
      );

      consoleErrorSpy.mockRestore();
      wrapper.unmount();
    });
  });

  describe('Films Section Display', () => {
    beforeEach(() => {
      vi.clearAllMocks();
    });

    afterEach(() => {
      vi.restoreAllMocks();
    });

    it('should display Films section header', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            films: [],
          },
        },
      };

      vi.spyOn(axios, 'get').mockResolvedValue(mockExtendedResponse);

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      await flushPromises();

      expect(wrapper.text()).toContain('Films');

      wrapper.unmount();
    });

    it('should show loading state while fetching films', async () => {
      let resolvePromise: any;
      const pendingPromise = new Promise((resolve) => {
        resolvePromise = resolve;
      });

      vi.spyOn(axios, 'get').mockReturnValue(pendingPromise as any);

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      await wrapper.vm.$nextTick();

      expect(wrapper.text()).toContain('Loading films...');

      resolvePromise({
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            films: [],
          },
        },
      });

      await flushPromises();

      wrapper.unmount();
    });

    it('should display list of films when data is loaded', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            films: [
              'https://www.swapi.tech/api/films/1',
              'https://www.swapi.tech/api/films/2',
            ],
          },
        },
      };

      const mockFilm1 = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            episode_id: 4,
            url: 'https://www.swapi.tech/api/films/1',
          },
        },
      };

      const mockFilm2 = {
        data: {
          data: {
            uid: '2',
            title: 'The Empire Strikes Back',
            episode_id: 5,
            url: 'https://www.swapi.tech/api/films/2',
          },
        },
      };

      vi.spyOn(axios, 'get')
        .mockResolvedValueOnce(mockExtendedResponse)
        .mockResolvedValueOnce(mockFilm1)
        .mockResolvedValueOnce(mockFilm2);

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      await flushPromises();

      expect(wrapper.text()).toContain('A New Hope');
      expect(wrapper.text()).toContain('Episode 4');
      expect(wrapper.text()).toContain('The Empire Strikes Back');
      expect(wrapper.text()).toContain('Episode 5');

      wrapper.unmount();
    });

    it('should show no films message when person has no films', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            films: [],
          },
        },
      };

      vi.spyOn(axios, 'get').mockResolvedValue(mockExtendedResponse);

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      await flushPromises();

      expect(wrapper.text()).toContain('No films found for this character.');

      wrapper.unmount();
    });

    it('should display error message when film fetching fails', async () => {
      const consoleErrorSpy = vi.spyOn(console, 'error').mockImplementation(() => {});
      
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            films: ['https://www.swapi.tech/api/films/1'],
          },
        },
      };

      vi.spyOn(axios, 'get')
        .mockResolvedValueOnce(mockExtendedResponse)
        .mockRejectedValueOnce(new Error('Film fetch failed'));

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      await flushPromises();

      expect(wrapper.text()).toContain('Failed to load some film details');

      consoleErrorSpy.mockRestore();
      wrapper.unmount();
    });
  });

  describe('Film Interaction', () => {
    beforeEach(() => {
      vi.clearAllMocks();
    });

    afterEach(() => {
      vi.restoreAllMocks();
    });

    it('should emit openFilm event when film is clicked', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            films: ['https://www.swapi.tech/api/films/1'],
          },
        },
      };

      const mockFilm = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            episode_id: 4,
            url: 'https://www.swapi.tech/api/films/1',
          },
        },
      };

      vi.spyOn(axios, 'get')
        .mockResolvedValueOnce(mockExtendedResponse)
        .mockResolvedValueOnce(mockFilm);

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      await flushPromises();

      const filmCards = wrapper.findAll('.cursor-pointer.bg-gray-50');
      expect(filmCards.length).toBeGreaterThan(0);

      await filmCards[0].trigger('click');

      expect(wrapper.emitted('openFilm')).toBeTruthy();
      expect(wrapper.emitted('openFilm')?.[0]).toEqual([mockFilm.data.data]);

      wrapper.unmount();
    });

    it('should emit openFilm with correct film data', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            films: [
              'https://www.swapi.tech/api/films/1',
              'https://www.swapi.tech/api/films/2',
            ],
          },
        },
      };

      const mockFilm1 = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            episode_id: 4,
            url: 'https://www.swapi.tech/api/films/1',
          },
        },
      };

      const mockFilm2 = {
        data: {
          data: {
            uid: '2',
            title: 'The Empire Strikes Back',
            episode_id: 5,
            url: 'https://www.swapi.tech/api/films/2',
          },
        },
      };

      vi.spyOn(axios, 'get')
        .mockResolvedValueOnce(mockExtendedResponse)
        .mockResolvedValueOnce(mockFilm1)
        .mockResolvedValueOnce(mockFilm2);

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      await flushPromises();

      const filmCards = wrapper.findAll('.cursor-pointer.bg-gray-50');
      expect(filmCards.length).toBe(2);

      // Click second film
      await filmCards[1].trigger('click');

      expect(wrapper.emitted('openFilm')).toBeTruthy();
      expect(wrapper.emitted('openFilm')?.[0]).toEqual([mockFilm2.data.data]);

      wrapper.unmount();
    });

    it('should display film icon for each film', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            films: ['https://www.swapi.tech/api/films/1'],
          },
        },
      };

      const mockFilm = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            episode_id: 4,
            url: 'https://www.swapi.tech/api/films/1',
          },
        },
      };

      vi.spyOn(axios, 'get')
        .mockResolvedValueOnce(mockExtendedResponse)
        .mockResolvedValueOnce(mockFilm);

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      await flushPromises();

      // Check for film icon SVG
      const svgIcons = wrapper.findAll('svg');
      const filmIcon = svgIcons.find(svg => svg.html().includes('M7 4v16M17 4v16'));
      expect(filmIcon?.exists()).toBe(true);

      wrapper.unmount();
    });

    it('should display arrow icon for each film', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            films: ['https://www.swapi.tech/api/films/1'],
          },
        },
      };

      const mockFilm = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            episode_id: 4,
            url: 'https://www.swapi.tech/api/films/1',
          },
        },
      };

      vi.spyOn(axios, 'get')
        .mockResolvedValueOnce(mockExtendedResponse)
        .mockResolvedValueOnce(mockFilm);

      const wrapper = mount(PersonDetail, {
        props: {
          person: mockPerson,
          isOpen: true,
        },
        global: {
          stubs: {
            Teleport: true,
          },
        },
      });

      await flushPromises();

      // Check for arrow icon SVG
      const svgIcons = wrapper.findAll('svg');
      const arrowIcon = svgIcons.find(svg => svg.html().includes('M9 5l7 7-7 7'));
      expect(arrowIcon?.exists()).toBe(true);

      wrapper.unmount();
    });
  });
});
